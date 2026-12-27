/* The "Video file" block: choose or drop a video, watch it upload, see it. It goes up in pieces; a dropped connection
   is retried, and choosing the same file again later carries on where it stopped. */
(({ blocks, element: { createElement: el, useState, useEffect }, blockEditor, components: c, data, coreData, apiFetch, url: { addQueryArgs } }) => {
  const PIECE = 8 * 1024 * 1024;
  const TRIES = 8;
  const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  /** Names a file by its size and its first and last megabyte, so it is recognised when chosen again. */
  const keyOf = async (file) => {
    const MB = 1024 * 1024;
    const bytes = await new Blob([String(file.size), file.slice(0, MB), file.slice(-MB)]).arrayBuffer();
    return [...new Uint8Array(await crypto.subtle.digest('SHA-256', bytes))].map((b) => b.toString(16).padStart(2, '0')).join('');
  };

  /** The answer, retried while the connection or the server is away. An answer that says no is final. */
  const ask = async (request) => {
    for (let n = 1; ; n++) {
      try { return await apiFetch(request); } catch (error) {
        if ((error.data?.status ?? 503) < 500 || error.data?.status === 507 || n === TRIES) throw error;
        await wait(Math.min(30000, 1000 * 2 ** n));
      }
    }
  };

  const upload = async (file, onProgress) => {
    const query = { key: await keyOf(file), name: file.name, size: file.size };
    let answer = await ask({ path: addQueryArgs('/rti/v1/video-upload', query) });
    while (!answer.id) {
      const offset = answer.received;
      onProgress(offset / file.size);
      answer = await ask({
        path: addQueryArgs('/rti/v1/video-upload', { ...query, offset }), method: 'POST',
        headers: { 'Content-Type': 'application/octet-stream' }, body: file.slice(offset, offset + PIECE),
      });
    }
    return answer;
  };

  const Edit = ({ attributes, setAttributes }) => {
    const [progress, setProgress] = useState(null);
    const [message, setMessage] = useState('');
    const video = coreData.useEntityRecord('postType', 'attachment', attributes.file, { enabled: Boolean(attributes.file) }).record;

    useEffect(() => { // nothing to publish until the file is here
      if (attributes.file) return;
      data.dispatch('core/editor').lockPostSaving('rti-no-video');
      return () => data.dispatch('core/editor').unlockPostSaving('rti-no-video');
    }, [attributes.file]);

    const start = async ([file]) => {
      if (!file) return;
      const { lockPostSaving, unlockPostSaving } = data.dispatch('core/editor');
      const stay = (e) => e.preventDefault();
      setMessage(''); setProgress(0); lockPostSaving('rti-video'); addEventListener('beforeunload', stay);
      const awake = await navigator.wakeLock?.request('screen').catch(() => null); // a phone that sleeps stops uploading
      try {
        const { id, hevc } = await upload(file, setProgress);
        setAttributes({ file: id });
        if (hevc) setMessage('Uploaded. This video is in HEVC, which some browsers can’t play. For everyone to see it, export it as an MP4 in H.264 and upload that instead.');
      } catch (error) {
        setMessage(error.data?.status ? error.message : 'The connection was lost. Choose the same file again to carry on where it stopped.');
      }
      setProgress(null); unlockPostSaving('rti-video'); removeEventListener('beforeunload', stay); awake?.release();
    };

    const choose = el(c.FormFileUpload, { accept: 'video/mp4,video/quicktime,video/webm,.m4v', onChange: (e) => start([...e.target.files]),
      onMouseDown: (e) => e.preventDefault(), // selecting the block would move the button away from under a finger
      variant: attributes.file ? 'secondary' : 'primary', __next40pxDefaultSize: true },
      attributes.file ? 'Replace the video' : 'Choose a video');
    return el('div', blockEditor.useBlockProps({ className: 'rti-video' }),
      message && el(c.Notice, { status: 'warning', isDismissible: false }, message),
      progress !== null
        ? el('div', { className: 'rti-video-progress', role: 'status' },
          el('p', null, `Uploading: ${Math.floor(progress * 100)}%. Keep this page open.`), el('progress', { value: progress, max: 1 }))
        : attributes.file
          ? el('div', null, video && el('video', { src: video.source_url, controls: true, preload: 'metadata' }), choose)
          : el('div', { className: 'rti-video-empty' },
            el(c.DropZone, { onFilesDrop: start, label: 'Drop the video here' }),
            el('p', null, 'Choose the video from this phone or computer, or drop it here. MP4 works best, at any length. You can save and publish once it is here.'), choose));
  };
  blocks.registerBlockType('rti/video', { edit: Edit, save: () => null });
})(window.wp);
