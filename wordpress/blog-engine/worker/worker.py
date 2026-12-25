#!/usr/bin/env python3
"""Does one job for the Reverse the Inversion blog engine, then exits. Cron runs it every minute under a lock.

    research (web)  ->  every source is downloaded  ->  write (sees only the downloads)  ->  separate check  ->  WordPress

It runs Claude Code signed in as the user that runs this script; there is no API key. It saves drafts only:
approving and publishing happen in WordPress, by a signed-in person.

RTI_WP    the wp-cli command for the site, for example: sudo -u rti-wp wp --path=/var/www/.../wordpress
RTI_WORK  a folder for the downloaded sources, one subfolder per post
"""
import gzip, html.parser, http.client, ipaddress, json, os, pathlib, re, shlex, shutil, socket, subprocess, sys, time, unicodedata, urllib.error, urllib.request, zlib

HERE = pathlib.Path(__file__).resolve().parent
WP = shlex.split(os.environ["RTI_WP"])
WORK = pathlib.Path(os.environ["RTI_WORK"])

RESEARCH_MODEL = "sonnet"
WRITING_MODEL = "opus"
CHECKING_MODEL = "opus"
MIN_SOURCES = 10        # downloads that must succeed before anything is written
SOFTEN_ROUNDS = 2       # times the writer may repair what the check failed
MAX_BYTES = 40_000_000
MAX_SECONDS = 180
BROWSER = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36"


class JobError(Exception):
    """Stops the job; the message shows on the review screen."""


# ── WordPress ──

def wp(*args, stdin=None):
    run = subprocess.run([*WP, "rti-blog", *args], input=stdin, capture_output=True, text=True)
    if run.returncode:
        raise JobError(f"WordPress refused the result: {run.stderr.strip()[-400:]}")
    return run.stdout


# ── Claude ──

def claude(prompt_file, data, schema, model, tools, cwd):
    """One separate, non-interactive Claude run. It sees the prompt, the data and, when it has Read, the files in cwd."""
    prompt = (HERE / "prompts" / "house-rules.md").read_text() + "\n\n" + (HERE / "prompts" / prompt_file).read_text()
    prompt += "\n\n<data>\n" + json.dumps(data, ensure_ascii=False, indent=1) + "\n</data>\n"
    web = [t for t in tools if t.startswith("Web")]
    deny = {"permissions": {"deny": ["Read(//etc/**)", "Read(//home/**)", "Read(//root/**)", "Read(//proc/**)", "Read(//var/www/**)"]}}
    cmd = ["claude", "-p", "--model", model, "--output-format", "json", "--json-schema", json.dumps(schema),
           "--tools", ",".join(tools), "--setting-sources", "", "--settings", json.dumps(deny), "--strict-mcp-config", "--no-session-persistence"]
    if web:
        cmd += ["--allowedTools", ",".join(web)]
    run = subprocess.run(cmd, input=prompt, capture_output=True, text=True, cwd=cwd, timeout=45 * 60)
    try:
        out = json.loads(run.stdout)
    except json.JSONDecodeError:
        raise JobError(f"Claude gave no answer: {(run.stderr or run.stdout).strip()[-300:]}")
    if out.get("is_error") or "structured_output" not in out:
        raise JobError(f"Claude stopped: {str(out.get('result'))[-300:]}")
    print(f"  {prompt_file}: {out.get('num_turns')} turns, ${out.get('total_cost_usd', 0):.2f} at API prices", flush=True)
    return out["structured_output"]


def obj(**props):
    return {"type": "object", "properties": props, "required": list(props), "additionalProperties": False}


def arr(items, **kw):
    return {"type": "array", "items": items, **kw}


STR, INT = {"type": "string"}, {"type": "integer"}
KIND = {"type": "string", "enum": ["primary", "official", "court", "legislative", "research", "book", "journalism", "proponent", "reference"]}
IDEAS = obj(ideas=arr(obj(entry_id=INT, title=STR, brief=STR)))
RESEARCH = obj(sources=arr(obj(title=STR, url=STR, kind=KIND, supports=STR, side={"type": "string", "enum": ["for", "against", "context"]})), findings=STR)
STANDING = {"type": "string", "enum": ["documented", "disputed", "unproven", "false"]}
POST = obj(title=STR, excerpt=STR, body=STR, weighed=arr(obj(claim=STR, standing=STANDING, why=STR), minItems=3),
           source_lines=arr(obj(n=INT, title=STR, supports=STR)))
CHECK = obj(
    answers=arr(obj(id=INT, verdict={"type": "string", "enum": ["supported", "unsupported", "uncited", "unmarked", "no_claim"]}, passages=arr(obj(source=INT, quote=STR)), note=STR)),
    not_allowed=arr(STR),
)


# ── Sources ──

real_getaddrinfo = socket.getaddrinfo


def public_only(host, *args, **kw):
    """Source addresses come from the web, so they may not point at this server or its network."""
    found = real_getaddrinfo(host, *args, **kw)
    if not all(ipaddress.ip_address(f[4][0].split("%")[0]).is_global for f in found):
        raise OSError("not a public address")
    return found


class PageText(html.parser.HTMLParser):
    SKIP = {"script", "style", "noscript", "svg", "template", "title"}
    BREAK = {"p", "div", "br", "li", "h1", "h2", "h3", "h4", "h5", "h6", "tr", "blockquote", "section", "article", "pre"}

    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.out, self.skipping = [], 0

    def handle_starttag(self, tag, attrs):
        self.skipping += tag in self.SKIP
        if tag in self.BREAK:
            self.out.append("\n")

    def handle_endtag(self, tag):
        self.skipping = max(0, self.skipping - (tag in self.SKIP))
        if tag in self.BREAK:
            self.out.append("\n")

    def handle_data(self, data):
        if not self.skipping:
            self.out.append(data)


def download(url, path):
    """Saves the full text of a source. Returns '' or the reason it can't be used."""
    if not re.match(r"https?://", url):
        return "The link isn't a web address"
    request = urllib.request.Request(url, headers={"User-Agent": BROWSER, "Accept": "text/html,application/pdf,*/*;q=0.8", "Accept-Language": "en", "Accept-Encoding": "identity"})
    raw, deadline = b"", time.monotonic() + MAX_SECONDS
    try:
        with urllib.request.urlopen(request, timeout=60) as r:
            while len(raw) <= MAX_BYTES and (chunk := r.read1(1 << 20)):
                raw += chunk
                if time.monotonic() > deadline:
                    return "The page is too slow to download"
            kind, charset, packed = r.headers.get_content_type(), r.headers.get_content_charset() or "utf-8", r.headers.get("Content-Encoding", "identity")
        if packed == "gzip":
            raw = gzip.decompress(raw)
        elif packed != "identity":
            return f"The page is sent in a form that can't be read ({packed})"
    except urllib.error.HTTPError as e:
        return f"The page answers with error {e.code}"
    except (OSError, ValueError, EOFError, zlib.error, http.client.HTTPException) as e:
        return f"The page doesn't open ({str(e)[:80]})"
    if len(raw) > MAX_BYTES:
        return "The file is too large to read"
    if raw[:1024].lstrip().startswith(b"%PDF"):
        try:
            run = subprocess.run(["pdftotext", "-enc", "UTF-8", "-", "-"], input=raw, capture_output=True, timeout=300)
        except subprocess.TimeoutExpired:
            return "The PDF takes too long to read"
        text = run.stdout.decode("utf-8", "replace")
    elif kind.startswith("text/") or "xml" in kind:
        text = raw.decode(charset if charset_known(charset) else "utf-8", "replace")
        if "html" in kind or "xml" in kind:
            page = PageText()
            page.feed(text)
            text = "".join(page.out)
    else:
        return f"It's a {kind} file, which can't be read as text"
    text = re.sub(r"[ \t\xa0]+", " ", re.sub(r"\s*\n\s*", "\n", text)).strip()
    if len(text) < 600:
        return "The page holds almost no readable text"
    path.write_text(text)
    return ""


def charset_known(name):
    try:
        "".encode(name)
        return True
    except LookupError:
        return False


def plain(text):
    """Letters and digits only, so that quotes, dashes, line breaks and hyphenation don't matter."""
    return re.sub(r"[\W_]+", "", unicodedata.normalize("NFKD", text)).lower()


# ── Steps ──

def research(job, folder):
    """Finds sources and downloads them. Returns the ones that opened, as {n: source}, with their text in sources/n.txt."""
    store = folder / "sources"
    opened, failed, seen, n = {}, [], set(), 0
    # On a rewrite, the post's own sources come first, so each keeps the number the post cites it by. The archive entry's follow.
    given = job["sources"] + job["entry"]["sources"]
    findings = ""
    for attempt in range(3):
        if attempt == 0:
            batch = given
        else:
            found = claude("research.md", {**brief(job), "already_open": [s["url"] for s in opened.values()], "did_not_open": failed}, RESEARCH, RESEARCH_MODEL, ["WebSearch", "WebFetch"], folder)
            batch, findings = found["sources"], findings + "\n" + found["findings"]
        for s in batch:
            if s["url"] in seen:
                continue
            seen.add(s["url"])
            n += 1
            problem = download(s["url"], store / f"{n}.txt")
            if problem:
                failed.append({"url": s["url"], "why": problem})
            else:
                opened[n] = {k: s[k] for k in ("title", "url", "kind", "supports")} | {"side": s.get("side", "")}
        new = [k for k, s in opened.items() if s["side"]]
        if attempt and (len(new) >= MIN_SOURCES or (job["kind"] == "revise" and len(opened) >= MIN_SOURCES)):
            break
    if len(opened) < MIN_SOURCES:
        raise JobError(f"Only {len(opened)} sources opened, and a post needs at least {MIN_SOURCES}")
    print(f"  {len(opened)} sources opened, {len(failed)} did not", flush=True)
    return opened, findings


def brief(job):
    current = {k: job[k] for k in ("title", "excerpt", "body", "weighed")} if job["body"] else None
    return {k: job[k] for k in ("title", "brief", "note")} | {"entry": job["entry"], "current_post": current}


CITE = re.compile(r"\[(\d+)\]")
KEEP = re.compile(r"^\{\{keep:(\d+)\}\}$", re.M)


def cites(text):
    return list(dict.fromkeys(int(n) for n in CITE.findall(text)))


def separate(text):
    """[1, 2] becomes [1][2]."""
    return re.sub(r"\[(\d+(?:\s*,\s*\d+)+)\]", lambda m: "".join(f"[{n.strip()}]" for n in m[1].split(",")), text)


def tidy(post):
    """Citations in one form, and none where the site shows none."""
    bare = lambda t: re.sub(r"\s+", " ", CITE.sub("", separate(t))).strip()
    return {"title": bare(post["title"]), "excerpt": bare(post["excerpt"]), "body": separate(post["body"]),
            "weighed": [{"claim": bare(w["claim"]), "standing": w["standing"], "why": separate(w["why"])} for w in post["weighed"]],
            "source_lines": post["source_lines"]}


def renumber(post, opened):
    """Numbers the sources in the order the post first cites them and drops the ones it doesn't use."""
    order = cites("\n".join([post["body"], *(w["why"] for w in post["weighed"])]))
    new = {old: i + 1 for i, old in enumerate(order)}
    swap = lambda t: CITE.sub(lambda m: f"[{new[int(m[1])]}]", t)
    lines = {s["n"]: {"title": s["title"], "supports": s["supports"]} for s in post["source_lines"]}
    sources = [opened[n] | lines.get(n, {}) for n in order]
    return {"title": post["title"], "excerpt": post["excerpt"], "body": swap(post["body"]), "weighed": [w | {"why": swap(w["why"])} for w in post["weighed"]]}, sources, order


ABBREVIATION = re.compile(r"(?:\b(?:Mr|Mrs|Ms|Dr|Prof|Gen|Col|Capt|Lt|Sgt|Adm|Cmdr|Sen|Rep|Gov|Pres|St|Rev|Hon|Brig|Maj|Fr|Jr|Sr|No|Nos|Vol|Sec|Secs|Fig|Figs|Pt|Pts|Sess|Cong|Doc|Ex|Exh|Art|Bros|al|vs|pp|p|ch|cf|ca|Inc|Co|Corp|Ltd|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sept|Sep|Oct|Nov|Dec)|\b[A-Z])\.$")


def split_sentences(line):
    """Cuts a line after a sentence's own closing marks and citations. When in doubt it doesn't cut, and the two are judged as one."""
    out, start = [], 0
    for m in re.finditer(r"(?<!\.\.)[.!?][\"”’')\]]*(?:\s?\[\d+\])*\s+(?!\[\d+\])(?=[^a-z\s])", line):
        so_far = line[start:m.end()]
        inside_quotation = so_far.count('"') % 2 or so_far.count("“") > so_far.count("”")
        if inside_quotation or ABBREVIATION.search(line[start:m.start() + 1]):
            continue
        out.append(line[start:m.end()].strip())
        start = m.end()
    return [s for s in [*out, line[start:].strip()] if s]


def split_post(title, excerpt, body, weighed):
    """Every piece of the post that can make a claim, numbered. No piece can go missing: the check must answer for each one."""
    pieces = [("title", title), *(("summary", s) for s in split_sentences(excerpt))]
    for line in body.split("\n"):
        text = re.sub(r"^(?:#{2,3}|>|[-*])\s+", "", line.strip())
        if text:
            whole = line.lstrip().startswith((">", "#"))  # a heading or a quotation is judged in one piece
            pieces += [("heading" if line.startswith("#") else "body", s) for s in ([text] if whole else split_sentences(text))]
    pieces += [("weighed claim", f"Claim: {w['claim']} Standing given: {w['standing']}. Because: {w['why']}") for w in weighed]
    return [{"id": i, "part": part, "text": text, "cites": cites(text)} for i, (part, text) in enumerate(pieces, 1)]


def quoted(text):
    """Quotations of five words or more in a sentence of the post."""
    found = re.findall(r"“([^”]+)”|\"([^\"]+)\"", text)
    parts = [p for pair in found for p in re.split(r"\s*(?:\[[^\]]*\]|\.\.\.|…)\s*", pair[0] or pair[1])]
    return [p for p in parts if len(p.split()) >= 5]


def judge(piece, said, texts):
    """The program's own verdict on what the check answered: (verdict, note)."""
    if said is None:
        return "unsupported", "The check gave no answer for this sentence."
    verdict, note = said["verdict"], said["note"]
    must_cite = piece["part"] in ("body", "weighed claim")
    if verdict == "no_claim" and piece["cites"]:
        verdict, note = "unsupported", "The check didn't say whether the source supports this."
    if verdict == "supported" and must_cite and not piece["cites"]:
        verdict, note = "uncited", "It states a fact without a citation."
    if verdict == "supported":
        proven = set()
        for p in said["passages"]:
            parts = [q for q in re.split(r"\s*(?:\[\.\.\.\]|\.\.\.|…)\s*", p["quote"]) if q.strip()]
            if len(p["quote"].split()) >= 6 and parts and all(plain(q) in texts.get(p["source"], "") for q in parts):
                proven.add(p["source"])
        missing = [n for n in piece["cites"] if n not in proven]
        if missing or not proven:
            which = ", ".join(f"source {n}" for n in missing) or "a source"
            verdict, note = "unsupported", f"The check found no matching passage in {which}, word for word."
    if verdict in ("supported", "no_claim"):
        for q in quoted(piece["text"].partition(" Because: ")[2] if piece["part"] == "weighed claim" else piece["text"]):
            if not any(plain(q) in texts.get(n, "") for n in piece["cites"] or texts):
                return "unsupported", f"The quotation “{q[:80]}” isn't in the cited source, word for word."
    return verdict, note


def check(title, excerpt, body, weighed, kept_text, sources, folder, files=None):
    """The separate check. A second Claude, which didn't write the post, reads every piece of it against each source's full text; then judge() looks up what it relied on.
    files are texts downloaded minutes ago, in the order of sources; without them each source is downloaded again."""
    texts, opened = {}, []
    for n, s in enumerate(sources, 1):
        path = folder / "check" / f"{n}.txt"
        problem = "" if files else download(s["url"], path)
        if files:
            shutil.copy(files[n - 1], path)
        opened.append({"n": n, "ok": not problem, "note": problem})
        texts[n] = "" if problem else plain(path.read_text())
    body = KEEP.sub(lambda m: kept_text.get(m[1], ""), body)
    pieces = split_post(title, excerpt, body, weighed)
    data = {"pieces": pieces, "sources": [{"n": i, "file": f"{i}.txt", "title": s["title"], "url": s["url"]} for i, s in enumerate(sources, 1)]}
    said = claude("check.md", data, CHECK, CHECKING_MODEL, ["Read", "Grep", "Glob"], folder / "check")

    answers = {a["id"]: a for a in said["answers"]}
    claims = []
    for piece in pieces:
        answer = answers.get(piece["id"])
        verdict, note = judge(piece, answer, texts)
        if verdict != "no_claim":
            claims.append({"sentence": re.sub(r"\*", "", piece["text"]), "verdict": verdict, "note": note if verdict != "supported" else "", "passages": answer["passages"] if answer else []})

    problems = [f"Not allowed on the site: {x}" for x in said["not_allowed"]]
    everything = "\n".join(p["text"] for p in pieces)
    problems += [f"It cites source {n}, which isn't in the list." for n in cites(everything) if n not in texts]
    if separate(everything) != everything:
        problems.append("Citations of two sources are written [1][2], not [1, 2].")
    if not re.search(r"^## .*disput", body, re.M | re.I):
        problems.append("The section on where it is disputed is missing.")
    return {"claims": claims, "sources": opened, "problems": problems}


def write_and_check(job, folder):
    opened, findings = research(job, folder)
    listing = [{"n": n, "file": f"sources/{n}.txt"} | s for n, s in opened.items()]
    read = ["Read", "Grep", "Glob"]
    draft = tidy(claude("write.md", {**brief(job), "research_notes": findings, "sources": listing, "entry_links": job["links"]}, POST, WRITING_MODEL, read, folder))
    for attempt in range(SOFTEN_ROUNDS + 1):
        last = attempt == SOFTEN_ROUNDS
        unknown = [n for n in cites("\n".join([draft["body"], *(w["why"] for w in draft["weighed"])])) if n not in opened]
        if unknown:
            if last:
                raise JobError(f"The draft kept citing sources that don't exist: {unknown}")
            failed, problems = [], [f"It cites source {n}, which doesn't exist." for n in unknown]
        else:
            post, sources, order = renumber(draft, opened)
            result = check(post["title"], post["excerpt"], post["body"], post["weighed"], job["kept_text"], sources, folder, [folder / "sources" / f"{n}.txt" for n in order])
            failed, problems = [c for c in result["claims"] if c["verdict"] != "supported"], result["problems"]
            print(f"  check {attempt + 1}: {len(result['claims'])} claims, {len(failed)} failed, {len(problems)} problems", flush=True)
            if last or not (failed or problems):
                return post | {"sources": sources, "check": result}
            # The writer works with the download numbers, so the failures are handed back in those.
            failed = [{"sentence": CITE.sub(lambda m: f"[{order[int(m[1]) - 1]}]", c["sentence"]), "verdict": c["verdict"], "note": re.sub(r"\bsource (\d+)", lambda m: f"source {order[int(m[1]) - 1]}" if 0 < int(m[1]) <= len(order) else m[0], c["note"], flags=re.I)} for c in failed]
        draft = tidy(claude("repair.md", {"note": job["note"], "post": draft, "failed_sentences": failed, "problems": problems, "sources": listing}, POST, WRITING_MODEL, read, folder))


def main():
    raw = wp("next").strip()
    if not raw:
        return
    job = json.loads(raw)
    if job["kind"] == "ideas":
        print("ideas", flush=True)
        WORK.mkdir(parents=True, exist_ok=True)
        try:
            print(wp("save", "ideas", stdin=json.dumps(claude("ideas.md", job, IDEAS, RESEARCH_MODEL, [""], WORK))), end="")
        except Exception as e:
            wp("fail", "ideas", stdin=str(e)[:300])
            sys.exit(f"  stopped: {e}")
        return
    print(f"{job['kind']} {job['id']}: {job['title']}", flush=True)
    folder = WORK / str(job["id"])
    if folder.exists():
        shutil.rmtree(folder)
    for sub in ("sources", "check"):
        (folder / sub).mkdir(parents=True)
    try:
        if job["kind"] == "check":
            result = {"check": check(job["title"], job["excerpt"], job["body"], job["weighed"], job["kept_text"], job["sources"], folder)}
        else:
            result = write_and_check(job, folder)
        print(wp("save", str(job["id"]), stdin=json.dumps(result)), end="")
    except Exception as e:  # whatever went wrong, the review screen says so
        why = str(e) if isinstance(e, JobError) else f"{type(e).__name__}: {str(e)[:200]}"
        print(f"  stopped: {why}", file=sys.stderr)
        wp("fail", str(job["id"]), stdin=why)
        sys.exit(1)


if __name__ == "__main__":
    socket.getaddrinfo = public_only
    main()
