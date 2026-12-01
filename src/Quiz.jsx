import { useEffect, useRef, useState } from 'react';
import Progress from './Progress.jsx';

const LETTERS = ['A', 'B', 'C', 'D'];

// phase: 'check' (answering) -> 'retry' (after a hint) -> 'next' (finished)
const FRESH = {
  selected: null, wrong: [], typed: '', hints: 0,
  phase: 'check', revealed: false, rereads: 0, hint: null,
};

// A question is a typed-answer question if it says so, or if it has no options
const isOpen = (q) => q.format === 'open' || !q.options?.length;

function toResult(q, s) {
  const open = isOpen(q);
  return {
    id: q.id,
    type: q.type,
    open,
    answer: open ? s.typed.trim() : '',
    attempts: open ? 1 : s.wrong.length + (s.revealed ? 0 : 1),
    hintsUsed: s.hints,
    firstTry: !open && s.wrong.length === 0,
    revealed: s.revealed,
    rereads: s.rereads,
  };
}

function checkAnswer(q, s) {
  if (isOpen(q)) {
    const text = q.thanks || 'Thank you for sharing your thinking.';
    return { ...s, phase: 'next', hint: { kind: 'good', text } };
  }
  if (s.selected === q.answer) {
    return { ...s, phase: 'next', hint: { kind: 'good', text: `Correct! ${q.explain}` } };
  }
  const wrong = [...s.wrong, s.selected];
  const n = wrong.length;
  if (n <= 2) {
    return {
      ...s, wrong, selected: null, hints: n, phase: 'retry',
      hint: { kind: 'hint', text: `Hint ${n}:  ${q.hints[n - 1]}` },
    };
  }
  const text = `The answer is ${LETTERS[q.answer]}. ${q.options[q.answer]} ${q.explain}`;
  return { ...s, wrong, selected: null, revealed: true, phase: 'next', hint: { kind: 'answer', text } };
}

function summary(results) {
  // Only multiple-choice questions are scored; the open question has no right answer yet
  const scored = results.filter((r) => !r.open);
  const right = scored.filter((r) => r.firstTry).length;
  const hints = scored.reduce((n, r) => n + r.hintsUsed, 0);
  return `You got ${right} of ${scored.length} multiple-choice questions right on the first try ` +
    `and used ${hints} ${hints === 1 ? 'hint' : 'hints'}. ` +
    'You also shared your own thinking on the last question.';
}

// How the reading went, left by the reading page
function loadReading() {
  try { return JSON.parse(sessionStorage.getItem('reading')) ?? []; } catch { return []; }
}

export default function Quiz({ title, passage, questions, aiEnabled }) {
  const [qi, setQi] = useState(0);
  const [s, setS] = useState(FRESH);
  const [results, setResults] = useState([]);
  const [finished, setFinished] = useState(false);
  const dialog = useRef(null);
  const heading = useRef(null);

  const q = questions[qi];
  const total = questions.length;
  const open = isOpen(q);
  const done = s.phase === 'next';

  // Move focus to each new question, but not on first load
  useEffect(() => {
    if (qi > 0) heading.current?.focus();
  }, [qi]);

  function finish() {
    setFinished(true);
    // Recording is best effort for now
    fetch('save.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ results, reading: loadReading() }),
    }).catch(() => {});
  }

  function mainAction() {
    if (s.phase === 'check') {
      const after = checkAnswer(q, s);
      setS(after);
      if (after.phase === 'next') setResults([...results, toResult(q, after)]);
    } else if (s.phase === 'retry') {
      setS({ ...s, phase: 'check' });
    } else if (qi < total - 1) {
      setQi(qi + 1);
      setS(FRESH);
    } else {
      finish();
    }
  }

  function reread() {
    setS({ ...s, rereads: s.rereads + 1 });
    dialog.current.showModal();
  }

  function optionClass(i) {
    if (s.wrong.includes(i)) return 'option is-wrong';
    if (done && i === q.answer) return 'option is-correct';
    if (s.selected === i) return 'option is-selected';
    return 'option';
  }

  let label = open ? 'Submit answer' : 'Check answer';
  if (s.phase === 'retry') label = 'Try again';
  if (done) label = qi === total - 1 ? 'See results' : 'Next question';
  const blocked = s.phase === 'check' && (open ? s.typed.trim() === '' : s.selected === null);

  return (
    <>
      <main className="app">
        <header className="qhead">
          <span className="brand">Learn-o-Pet</span>
          <h1 className="stage-title" aria-live="polite">
            {finished ? 'Done' : `Question ${qi + 1} of ${total}`}
          </h1>
          {!finished && <span className="tag">{q.qar}</span>}
          <Progress label="Question progress" value={qi + 1} total={total} />
        </header>

        {finished ? (
          <section className="card done">
            <h2>Questions finished</h2>
            <p>{summary(results)}</p>
            <div className="done__actions">
              <a className="btn" href="index.php">Read the story again</a>
              {aiEnabled && <a className="btn btn--primary" href="index.php?new=1">New story</a>}
            </div>
          </section>
        ) : (
          <section className="quiz">
            <h2 className="question" ref={heading} tabIndex={-1}>{q.text}</h2>

            {open ? (
              <div className="options options--open">
                <textarea className="answer-box" maxLength={500} aria-label="Your answer"
                  placeholder={q.placeholder || 'Type your answer here…'}
                  value={s.typed} readOnly={done}
                  onChange={(e) => setS({ ...s, typed: e.target.value })} />
              </div>
            ) : (
              <div className="options">
                {q.options.map((text, i) => (
                  <button key={`${q.id}-${i}`} type="button" className={optionClass(i)}
                    disabled={done || s.wrong.includes(i)} aria-pressed={s.selected === i}
                    onClick={() => setS({ ...s, selected: i })}>
                    <span className="option__letter">{LETTERS[i]}.</span>
                    <span>{text}</span>
                  </button>
                ))}
              </div>
            )}

            <div role="status">
              {s.hint && <p className={`hintbox hintbox--${s.hint.kind}`}>{s.hint.text}</p>}
            </div>

            <div className="actions">
              <button className="btn btn--wide" type="button" onClick={reread}>Read the story again</button>
              <button className="btn btn--primary btn--wide" type="button" disabled={blocked}
                onClick={mainAction}>{label}</button>
            </div>
          </section>
        )}
      </main>

      <dialog className="dialog dialog--story" ref={dialog}>
        <h2>{title}</h2>
        <p className="passage">{passage}</p>
        <div className="dialog__actions">
          <button className="btn btn--primary" type="button" onClick={() => dialog.current.close()}>
            Back to the question
          </button>
        </div>
      </dialog>
    </>
  );
}
