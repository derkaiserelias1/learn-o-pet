import { useEffect, useRef, useState } from 'react';
import Progress from './Progress.jsx';
import { matchWords, normalize } from './match.js';
import { startRecording, transcribe } from './speech.js';

const synth = 'speechSynthesis' in window ? window.speechSynthesis : null;
const MAX_TRIES = 3;
const FRESH = { mic: 'idle', found: [], tries: 0, feedback: '' }; // mic: idle, starting, on, checking

const HINTS = {
  idle: 'Tap, then read the sentence aloud',
  starting: 'Turning on the mic…',
  on: 'Listening. Tap again when done',
  checking: 'Checking…',
};

function saveReading(list) {
  try { sessionStorage.setItem('reading', JSON.stringify(list)); } catch { /* best effort */ }
}

// Sentences 1-3, 4-6 and 7-8 get their own picture. A scene without one uses
// the nearest earlier picture, or else the first one found.
function pictureFor(pictures, index) {
  const scene = Math.min(Math.floor(index / 3), 2);
  return pictures.slice(0, scene + 1).findLast(Boolean) ?? pictures.find(Boolean) ?? null;
}

export default function Reader({ stage, title, image, pictures, sentences, nextUrl, speech }) {
  const [index, setIndex] = useState(0);
  const [speaking, setSpeaking] = useState(false);
  const [s, setS] = useState(FRESH);
  const dialog = useRef(null);
  const utterance = useRef(null);
  const recording = useRef(null);
  const attempt = useRef(0); // changes whenever older mic work should be ignored
  const reading = useRef([]);

  const total = sentences.length;
  const last = index === total - 1;
  const picture = pictureFor(pictures, index) ?? (image ? { src: image, alt: '' } : null);
  const words = sentences[index].split(/\s+/);
  const isDone = (i) => s.found.includes(i) || normalize(words[i]) === '';
  const complete = words.every((_, i) => isDone(i));
  const canMic = speech && !!navigator.mediaDevices && 'MediaRecorder' in window;

  function stopSpeech() {
    utterance.current = null;
    if (synth) synth.cancel();
    setSpeaking(false);
  }

  function stopAll() {
    stopSpeech();
    attempt.current++;
    recording.current?.cancel();
    recording.current = null;
    setS((x) => ({ ...x, mic: 'idle' }));
  }

  useEffect(() => {
    saveReading([]);
    window.addEventListener('pagehide', stopAll);
    return () => window.removeEventListener('pagehide', stopAll);
  }, []);

  // Every word recognized: move on after a moment
  useEffect(() => {
    if (!complete) return undefined;
    const t = setTimeout(next, 1400);
    return () => clearTimeout(t);
  }, [complete, index]);

  // Read the sentence aloud as a sample
  function listen() {
    if (speaking) {
      stopSpeech();
      return;
    }
    stopAll();
    if (!synth) {
      setS((x) => ({ ...x, feedback: 'Listening is not supported in this browser.' }));
      return;
    }
    const u = new SpeechSynthesisUtterance(sentences[index]);
    u.lang = 'en-US';
    u.rate = 0.8; // slower, so the child can follow along
    // Ignore late events from a sentence that was already stopped
    u.onend = u.onerror = () => {
      if (utterance.current === u) setSpeaking(false);
    };
    utterance.current = u;
    setSpeaking(true);
    synth.speak(u);
  }

  async function toggleMic() {
    if (s.mic === 'on') {
      recording.current?.stop();
      return;
    }
    if (s.mic !== 'idle' || complete) return;
    stopSpeech();
    if (!canMic) {
      const feedback = speech ? 'This browser cannot use the mic here.' : 'Voice check is not connected yet.';
      setS({ ...s, feedback });
      return;
    }

    const id = ++attempt.current;
    const before = s;
    setS({ ...s, mic: 'starting', feedback: '' });
    try {
      const rec = await startRecording((blob, heardSound) => {
        recording.current = null;
        if (id === attempt.current) check(id, before, blob, heardSound);
      });
      if (id !== attempt.current) {
        rec.cancel();
        return;
      }
      recording.current = rec;
      setS({ ...before, mic: 'on', feedback: '' });
    } catch {
      if (id === attempt.current) {
        setS({ ...before, mic: 'idle', feedback: 'Please allow the microphone, then try again.' });
      }
    }
  }

  async function check(id, before, blob, heardSound) {
    if (!heardSound) {
      setS({ ...before, mic: 'idle', feedback: 'I could not hear you. Please try again.' });
      return;
    }
    setS({ ...before, mic: 'checking', feedback: '' });
    let text;
    try {
      text = await transcribe(blob);
    } catch (e) {
      if (id !== attempt.current) return;
      const feedback = e.message === 'busy'
        ? 'The voice check is busy. Wait a moment, then try again.'
        : 'The voice check is not working right now. You can use Next sentence.';
      setS({ ...before, mic: 'idle', feedback }); // not counted as a try
      return;
    }
    if (id !== attempt.current) return;

    const found = matchWords(words, before.found, text);
    const tries = before.tries + 1;
    const all = words.every((w, i) => found.includes(i) || normalize(w) === '');
    let feedback = 'Good try! Read the underlined words again.';
    if (all) feedback = 'Great reading!';
    else if (tries >= MAX_TRIES) feedback = 'Good effort! You can go to the next sentence, or try again.';
    setS({ mic: 'idle', found, tries, feedback });
  }

  function next() {
    stopAll();
    const missed = words.filter((_, i) => !isDone(i));
    reading.current.push({ sentence: index + 1, tries: s.tries, missed });
    saveReading(reading.current);
    if (last) {
      location.href = nextUrl;
      return;
    }
    setS(FRESH);
    setIndex(index + 1);
  }

  function exit() {
    stopAll();
    dialog.current.showModal();
  }

  function wordClass(i) {
    if (s.found.includes(i)) return 'word word--heard';
    return s.tries > 0 && !isDone(i) ? 'word word--missed' : 'word';
  }

  return (
    <>
      <main className="app">
        <header className="topbar">
          <span className="brand">Learn-o-Pet</span>
          <h1 className="stage-title">Stage {stage} · {title}</h1>
          <button className="btn btn--small" type="button" onClick={exit}>Exit</button>
        </header>

        <Progress label="Reading progress" value={index + 1} total={total} />
        <p className="count" aria-live="polite">Sentence {index + 1} of {total}</p>

        <section className="reader">
          <div>
            {picture ? (
              <div className="picture picture--filled">
                <img key={picture.src} src={picture.src} alt={picture.alt} />
              </div>
            ) : (
              <div className="picture" aria-label="Story picture"><span>Story picture</span></div>
            )}
            {picture?.credit && <p className="credit">{picture.credit}</p>}
          </div>

          <div className="text">
            {index > 0 && (
              <p className="prev">
                <span className="tick" aria-hidden="true">✓</span>
                <span>{sentences[index - 1]}</span>
              </p>
            )}
            <p className="current">
              {words.map((w, i) => (
                <span key={`${index}-${i}`}>{i > 0 && ' '}<span className={wordClass(i)}>{w}</span></span>
              ))}
            </p>
            {!last && <p className="upcoming" aria-hidden="true">{sentences[index + 1]}</p>}
            <p className="feedback" aria-live="polite">{s.feedback}</p>
          </div>
        </section>

        <section className="controls">
          <button className="btn btn--side" type="button" aria-pressed={speaking} onClick={listen}>
            {speaking ? 'Stop' : 'Listen'}
          </button>

          <div className="mic-wrap">
            <button className="mic" type="button" aria-pressed={s.mic === 'on'} aria-label="Microphone"
              disabled={s.mic === 'starting' || s.mic === 'checking' || complete}
              onClick={toggleMic}>MIC</button>
            <span className="mic-hint">{HINTS[s.mic]}</span>
          </div>

          <button className={s.tries >= MAX_TRIES && !complete ? 'btn btn--side btn--primary' : 'btn btn--side'}
            type="button" onClick={next}>
            {last ? 'Finish' : 'Next sentence'}
          </button>
        </section>
      </main>

      <dialog className="dialog" ref={dialog}>
        <h2>Leave this story?</h2>
        <p>Your place in the story will not be saved.</p>
        <div className="dialog__actions">
          <button className="btn" type="button" onClick={() => dialog.current.close()}>Keep reading</button>
          <a className="btn btn--primary" href="index.php?exit=1">Exit</a>
        </div>
      </dialog>
    </>
  );
}
