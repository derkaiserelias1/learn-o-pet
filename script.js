(function () {
  var sentences = window.STORY.sentences;
  var total = sentences.length;
  var index = 0;
  var micOn = false;

  var $ = function (id) { return document.getElementById(id); };
  var els = {
    count: $('count'), progress: $('progress'), fill: $('progressFill'),
    prev: $('prev'), prevText: $('prevText'), current: $('current'),
    upcoming: $('upcoming'), feedback: $('feedback'),
    listen: $('listenBtn'), mic: $('micBtn'), micHint: $('micHint'), next: $('nextBtn'),
    exit: $('exitBtn'), dialog: $('exitDialog'), stay: $('stayBtn')
  };

  var synth = 'speechSynthesis' in window ? window.speechSynthesis : null;
  var speaking = false;

  /* ---------- Rendering ---------- */
  function render() {
    var n = index + 1;
    els.count.textContent = 'Sentence ' + n + ' of ' + total;
    els.fill.style.width = (n / total * 100) + '%';
    els.progress.setAttribute('aria-valuenow', n);

    els.current.textContent = sentences[index];

    if (index > 0) {
      els.prevText.textContent = sentences[index - 1];
      els.prev.hidden = false;
    } else {
      els.prev.hidden = true;
    }

    els.upcoming.textContent = index < total - 1 ? sentences[index + 1] : '';
    els.upcoming.hidden = index >= total - 1;
    els.next.textContent = index === total - 1 ? 'Finish' : 'Next sentence';
    els.feedback.textContent = '';
  }

  /* ---------- Listen (sample of how the sentence is said) ---------- */
  function setListening(on) {
    speaking = on;
    els.listen.textContent = on ? 'Stop' : 'Listen';
    els.listen.setAttribute('aria-pressed', on ? 'true' : 'false');
  }

  function stopSpeech() {
    if (synth) synth.cancel();
    setListening(false);
  }

  function listen() {
    if (!synth) {
      els.feedback.textContent = 'Listening is not supported in this browser.';
      return;
    }
    if (speaking) { stopSpeech(); return; }

    stopMic();
    var u = new SpeechSynthesisUtterance(sentences[index]);
    u.lang = 'en-US';
    u.rate = 0.8; // slower, so the child can follow along
    u.onend = u.onerror = function () { setListening(false); };
    synth.cancel();
    setListening(true);
    synth.speak(u);
  }

  /* ---------- Mic (placeholder, no recognition yet) ---------- */
  function stopMic() {
    micOn = false;
    els.mic.setAttribute('aria-pressed', 'false');
    els.micHint.textContent = 'Tap, then read the sentence aloud';
  }

  function toggleMic() {
    if (micOn) {
      stopMic();
      els.feedback.textContent = 'Voice check is not connected yet.';
      return;
    }
    stopSpeech();
    micOn = true;
    els.mic.setAttribute('aria-pressed', 'true');
    els.micHint.textContent = 'Mic on. Tap again when done';
    els.feedback.textContent = '';
  }

  /* ---------- Navigation ---------- */
  function next() {
    stopSpeech();
    stopMic();
    if (index < total - 1) {
      index++;
      render();
    } else {
      finish();
    }
  }

  function finish() {
    // Reading is done: go to the comprehension questions
    location.href = window.STORY.nextUrl;
  }

  /* ---------- Events ---------- */
  els.listen.addEventListener('click', listen);
  els.mic.addEventListener('click', toggleMic);
  els.next.addEventListener('click', next);

  els.exit.addEventListener('click', function () {
    stopSpeech();
    stopMic();
    if (els.dialog.showModal) els.dialog.showModal();
    else if (confirm('Leave this story?')) location.href = 'index.php?exit=1';
  });
  els.stay.addEventListener('click', function () { els.dialog.close(); });

  window.addEventListener('pagehide', stopSpeech);

  render();
})();
