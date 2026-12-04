// formcycle posts its height on changes; only accept messages from the form iframes themselves
window.addEventListener('message', event => {
  const height = Number(event.data?.height)
  if (!Number.isFinite(height) || height <= 0) {
    return
  }
  for (const iframeElement of document.querySelectorAll('iframe.xm-formcycle-iframe')) {
    if (iframeElement.contentWindow === event.source) {
      iframeElement.style.height = `${height}px`
    }
  }
})
