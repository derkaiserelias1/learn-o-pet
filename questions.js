(function () {
  var Q = window.QUIZ.questions;
  var total = Q.length;
  var letters = ['A', 'B', 'C', 'D'];
  var qi = 0, q, st, box;
  var results = [];

  var $ = function (id) { return document.getElementById(id); };
  var els = {
    count: $('qCount'), tag: $('qTag'), progress: $('progress'), fill: $('progressFill'),
    text: $('qText'), options: $('options'), hint: $('hintBox'),
    main: $('mainBtn'), reread: $('rereadBtn'),
    quiz: $('quiz'), results: $('results'), resultText: $('resultText'),
    dialog: $('storyDialog'), closeStory: $('closeStory')
  };

  // A question is a typed-answer question if it says so, or if it has no options
  function isOpen() { return q.format === 'open' || !q.options || q.options.length === 0; }

  /* ---------- Question setup ---------- */
  function startQuestion() {
    q = Q[qi];
    st = { selected: null, wrong: [], hints: 0, done: false, revealed: false, rereads: 0, mode: 'check' };

    els.count.textContent = 'Question ' + (qi + 1) + ' of ' + total;
    els.tag.textContent = q.qar;
    els.fill.style.width = ((qi + 1) / total * 100) + '%';
    els.progress.setAttribute('aria-valuenow', qi + 1);
    els.text.textContent = q.text;
    els.hint.hidden = true;
    els.hint.className = 'hintbox';
    els.options.innerHTML = '';

    if (isOpen()) {
      els.options.className = 'options options--open';
      box = document.createElement('textarea');
      box.className = 'answer-box';
      box.maxLength = 500;
      box.placeholder = q.placeholder || 'Type your answer here…';
      box.setAttribute('aria-label', 'Your answer');
      box.addEventListener('input', paint);
      els.options.appendChild(box);
    } else {
      els.options.className = 'options';
      q.options.forEach(function (text, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'option';
        var l = document.createElement('span');
        l.className = 'option__letter';
        l.textContent = letters[i] + '.';
        var t = document.createElement('span');
        t.textContent = text;
        b.appendChild(l);
        b.appendChild(t);
        b.addEventListener('click', function () { select(i); });
        els.options.appendChild(b);
      });
    }
    paint();
  }

  /* ---------- Drawing state ---------- */
  function paint() {
    if (!isOpen()) {
      var btns = els.options.children;
      for (var i = 0; i < btns.length; i++) {
        var isWrong = st.wrong.indexOf(i) > -1;
        var cls = 'option';
        if (isWrong) cls += ' is-wrong';
        else if (st.done && i === q.answer) cls += ' is-correct';
        else if (st.selected === i) cls += ' is-selected';
        btns[i].className = cls;
        btns[i].disabled = st.done || isWrong;
        btns[i].setAttribute('aria-pressed', st.selected === i ? 'true' : 'false');
      }
    }

    if (st.mode === 'check') {
      if (isOpen()) {
        els.main.textContent = 'Submit answer';
        els.main.disabled = box.value.trim() === '';
      } else {
        els.main.textContent = 'Check answer';
        els.main.disabled = st.selected === null;
      }
    } else if (st.mode === 'retry') {
      els.main.textContent = 'Try again';
      els.main.disabled = false;
    } else {
      els.main.textContent = qi === total - 1 ? 'See results' : 'Next question';
      els.main.disabled = false;
    }
  }

  function showHint(kind, text) {
    els.hint.textContent = text;
    els.hint.className = 'hintbox hintbox--' + kind;
    els.hint.hidden = false;
  }

  /* ---------- Actions ---------- */
  function select(i) {
    if (st.done || st.wrong.indexOf(i) > -1) return;
    st.selected = i;
    paint();
  }

  function submitOpen() {
    st.done = true;
    st.mode = 'next';
    box.readOnly = true;
    showHint('good', q.thanks || 'Thank you for sharing your thinking.');
    record();
  }

  function check() {
    if (isOpen()) {
      submitOpen();
    } else if (st.selected === q.answer) {
      st.done = true;
      st.mode = 'next';
      showHint('good', 'Correct! ' + q.explain);
      record();
    } else {
      st.wrong.push(st.selected);
      st.selected = null;
      if (st.wrong.length === 1) {
        st.hints = 1;
        st.mode = 'retry';
        showHint('hint', 'Hint 1:  ' + q.hints[0]);
      } else if (st.wrong.length === 2) {
        st.hints = 2;
        st.mode = 'retry';
        showHint('hint', 'Hint 2:  ' + q.hints[1]);
      } else {
        st.done = true;
        st.revealed = true;
        st.mode = 'next';
        showHint('answer', 'The answer is ' + letters[q.answer] + '. ' + q.options[q.answer] + ' ' + q.explain);
        record();
      }
    }
    paint();
    if (!st.done) els.main.focus();
  }

  function mainAction() {
    if (st.mode === 'check') {
      if (isOpen() ? box.value.trim() !== '' : st.selected !== null) check();
    } else if (st.mode === 'retry') {
      st.mode = 'check';
      paint();
    } else if (qi < total - 1) {
      qi++;
      startQuestion();
      els.text.setAttribute('tabindex', '-1');
      els.text.focus();
    } else {
      showResults();
    }
  }

  /* ---------- Recording ---------- */
  function record() {
    if (isOpen()) {
      results.push({
        id: q.id, type: q.type, open: true,
        answer: box.value.trim(),
        attempts: 1, hintsUsed: 0, firstTry: false, revealed: false,
        rereads: st.rereads
      });
      return;
    }
    results.push({
      id: q.id,
      type: q.type,
      open: false,
      attempts: st.wrong.length + (st.revealed ? 0 : 1),
      hintsUsed: st.hints,
      firstTry: st.wrong.length === 0,
      revealed: st.revealed,
      rereads: st.rereads
    });
  }

  function showResults() {
    // Only multiple-choice questions are scored; the open question has no right answer yet
    var scored = results.filter(function (r) { return !r.open; });
    var right = scored.filter(function (r) { return r.firstTry; }).length;
    var hints = scored.reduce(function (n, r) { return n + r.hintsUsed; }, 0);
    els.resultText.textContent = 'You got ' + right + ' of ' + scored.length +
      ' multiple-choice questions right on the first try and used ' + hints +
      (hints === 1 ? ' hint.' : ' hints.') + ' You also shared your own thinking on the last question.';
    els.quiz.hidden = true;
    els.results.hidden = false;
    els.count.textContent = 'Done';
    els.tag.hidden = true;
    els.fill.style.width = '100%';

    try {
      fetch('save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ results: results })
      });
    } catch (e) { /* recording is best effort for now */ }
  }

  /* ---------- Events ---------- */
  els.main.addEventListener('click', mainAction);
  els.reread.addEventListener('click', function () {
    st.rereads++;
    if (els.dialog.showModal) els.dialog.showModal();
  });
  els.closeStory.addEventListener('click', function () { els.dialog.close(); });

  // Version stamp so you can see this script is the current one
  var stamp = $('build');
  if (stamp) stamp.textContent += ' · script v5';

  startQuestion();
})();
