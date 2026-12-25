#!/usr/bin/env python3
"""Does one job for the Reverse the Inversion blog engine, then exits. Cron runs it every minute under a lock.

    research (web)  ->  every source is downloaded  ->  write (sees only the downloads)  ->  separate check  ->  WordPress

It runs Claude Code signed in as the user that runs this script; there is no API key. It saves drafts only:
approving and publishing happen in WordPress, by a signed-in person.

RTI_WP    the wp-cli command for the site, for example: sudo -u rti-wp wp --path=/var/www/.../wordpress
RTI_WORK  a folder for the downloaded sources, one subfolder per post
"""
import html.parser, http.client, ipaddress, json, os, pathlib, re, shlex, shutil, socket, subprocess, sys, unicodedata, urllib.error, urllib.request

HERE = pathlib.Path(__file__).resolve().parent
WP = shlex.split(os.environ["RTI_WP"])
WORK = pathlib.Path(os.environ["RTI_WORK"])

RESEARCH_MODEL = "sonnet"
WRITING_MODEL = "opus"
CHECKING_MODEL = "opus"
MIN_SOURCES = 10        # downloads that must succeed before anything is written
SOFTEN_ROUNDS = 2       # times the writer may repair what the check failed
MAX_BYTES = 40_000_000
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
POST = obj(title=STR, excerpt=STR, body=STR, weighed=arr(obj(claim=STR, standing=STANDING, why=STR), minItems=3))
CHECK = obj(
    claims=arr(obj(sentence=STR, sources=arr(INT), verdict={"type": "string", "enum": ["supported", "unsupported", "uncited", "unmarked"]}, quote=STR, note=STR)),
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
    SKIP = {"script", "style", "noscript", "svg", "template", "head"}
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
    request = urllib.request.Request(url, headers={"User-Agent": BROWSER, "Accept": "text/html,application/pdf,*/*;q=0.8", "Accept-Language": "en"})
    try:
        with urllib.request.urlopen(request, timeout=60) as r:
            raw, kind, charset = r.read(MAX_BYTES + 1), r.headers.get_content_type(), r.headers.get_content_charset() or "utf-8"
    except urllib.error.HTTPError as e:
        return f"The page answers with error {e.code}"
    except (OSError, ValueError, http.client.HTTPException) as e:
        return f"The page doesn't open ({str(e)[:80]})"
    if len(raw) > MAX_BYTES:
        return "The file is too large to read"
    if raw[:1024].lstrip().startswith(b"%PDF"):
        run = subprocess.run(["pdftotext", "-layout", "-enc", "UTF-8", "-", "-"], input=raw, capture_output=True, timeout=300)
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
    # On a rewrite, the post's current sources stay available, along with the archive entry's.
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
    return {k: job[k] for k in ("title", "brief", "note")} | {"entry": job["entry"], "current_post": job["body"]}


CITE = re.compile(r"\[(\d+)\]")


def renumber(post, opened):
    """Numbers the sources in the order the post first cites them and drops the ones it doesn't use."""
    everything = "\n".join([post["body"], *(w["why"] for w in post["weighed"])])
    order = list(dict.fromkeys(int(m) for m in CITE.findall(everything)))
    unknown = [n for n in order if n not in opened]
    if unknown:
        raise JobError(f"The draft cites sources that don't exist: {unknown}")
    new = {old: i + 1 for i, old in enumerate(order)}
    swap = lambda t: CITE.sub(lambda m: f"[{new[int(m[1])]}]", t)
    renumbered = post | {"body": swap(post["body"]), "excerpt": CITE.sub("", post["excerpt"]).strip(), "weighed": [w | {"claim": CITE.sub("", w["claim"]).strip(), "why": swap(w["why"])} for w in post["weighed"]]}
    return renumbered, [opened[n] for n in order], order


def sentences(text):
    """The post's sentences, so that none with a citation escapes the check."""
    lines = [re.sub(r"^(#+|>|-) +", "", l) for l in text.split("\n") if not l.startswith("#")]
    return [s.strip() for l in lines for s in re.split(r"(?<=[.!?”\"])(?<!\b[A-Z]\.)((?:\[\d+\])*)\s+(?=[“\"A-Z])", l) if s and s.strip()]


def check(title, excerpt, body, weighed, sources, folder, files=None):
    """The separate check. A second Claude, which didn't write the post, reads it against each source's full text; then every quote it relies on is looked up there.
    files are texts downloaded minutes ago, in the order of sources; without them each source is downloaded again."""
    texts, results = {}, []
    for n, s in enumerate(sources, 1):
        path = folder / "check" / f"{n}.txt"
        problem = "" if files else download(s["url"], path)
        if files:
            shutil.copy(files[n - 1], path)
        results.append({"n": n, "ok": not problem, "note": problem})
        texts[n] = "" if problem else plain(path.read_text())
    whole = "\n\n".join([excerpt, body, *(f"{w['claim']} ({w['standing']}). {w['why']}" for w in weighed)])
    (folder / "check" / "post.md").write_text(f"# {title}\n\n{whole}\n")
    data = {"title": title, "summary": excerpt, "body": body, "claims_weighed": weighed, "sources": [{"n": i, "file": f"{i}.txt", "title": s["title"], "url": s["url"]} for i, s in enumerate(sources, 1)]}
    said = claude("check.md", data, CHECK, CHECKING_MODEL, ["Read", "Grep", "Glob"], folder / "check")

    claims, covered = [], ""
    post_text = plain(CITE.sub("", whole))
    for c in said["claims"]:
        bare = plain(CITE.sub("", c["sentence"]))
        if not bare or bare not in post_text:
            continue  # not a sentence of this post
        covered += bare + "|"
        c["sentence"] = re.sub(r"^(#+|>|-) +|\*", "", c["sentence"])
        if c["verdict"] == "supported":
            quotes = [q for q in re.split(r"\s*(?:\[?\.\.\.\]?|…)\s*", c["quote"]) if len(plain(q)) >= 12]
            missing = not quotes or not all(any(plain(q) in texts.get(n, "") for n in c["sources"]) for q in quotes)
            if missing:
                c |= {"verdict": "unsupported", "note": "The passage the check relied on isn't in the source, word for word."}
        claims.append(c)
    for s in sentences(whole):
        bare = plain(CITE.sub("", s))
        if CITE.search(s) and bare and not any(bare in done or done in bare for done in covered.split("|") if done):
            claims.append({"sentence": s, "sources": [int(n) for n in CITE.findall(s)], "verdict": "unsupported", "quote": "", "note": "The check skipped this sentence."})

    problems = [f"Not allowed on the site: {x}" for x in said["not_allowed"]]
    cited = {int(n) for n in CITE.findall(whole)}
    problems += [f"It cites source {n}, which isn't in the list." for n in sorted(cited - set(range(1, len(sources) + 1)))]
    if not re.search(r"^## .*disput", body, re.M | re.I):
        problems.append("The section on where it is disputed is missing.")
    return {"claims": claims, "sources": results, "problems": problems}


def failures(result):
    return [c for c in result["claims"] if c["verdict"] != "supported"], result["problems"]


def write_and_check(job, folder):
    opened, findings = research(job, folder)
    listing = [{"n": n, "file": f"sources/{n}.txt"} | s for n, s in opened.items()]
    draft = claude("write.md", {**brief(job), "research_notes": findings, "sources": listing, "entry_links": job["links"]}, POST, WRITING_MODEL, ["Read", "Grep", "Glob"], folder)
    for attempt in range(SOFTEN_ROUNDS + 1):
        post, sources, order = renumber(draft, opened)
        result = check(post["title"], post["excerpt"], post["body"], post["weighed"], sources, folder, [folder / "sources" / f"{n}.txt" for n in order])
        claims, problems = failures(result)
        print(f"  check {attempt + 1}: {len(result['claims'])} claims, {len(claims)} failed, {len(problems)} problems", flush=True)
        if not (claims or problems) or attempt == SOFTEN_ROUNDS:
            return post | {"sources": sources, "check": result}
        # The writer works with the download numbers, so the failures are handed back in those.
        back = [c | {"sources": [order[n - 1] for n in c["sources"] if 0 < n <= len(order)], "sentence": CITE.sub(lambda m: f"[{order[int(m[1]) - 1]}]", c["sentence"])} for c in claims]
        draft = claude("repair.md", {"post": draft, "failed_sentences": back, "problems": problems, "sources": listing}, POST, WRITING_MODEL, ["Read", "Grep", "Glob"], folder)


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
        except (JobError, OSError, subprocess.TimeoutExpired) as e:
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
            result = {"check": check(job["title"], job["excerpt"], job["body"], job["weighed"], job["sources"], folder)}
        else:
            result = write_and_check(job, folder)
        print(wp("save", str(job["id"]), stdin=json.dumps(result)), end="")
    except (JobError, OSError, subprocess.TimeoutExpired, KeyError) as e:
        why = str(e) if isinstance(e, JobError) else f"{type(e).__name__}: {str(e)[:200]}"
        print(f"  stopped: {why}", file=sys.stderr)
        wp("fail", str(job["id"]), stdin=why)
        sys.exit(1)


if __name__ == "__main__":
    socket.getaddrinfo = public_only
    main()
