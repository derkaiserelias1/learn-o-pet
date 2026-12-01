import { useEffect, useRef, useState } from 'react';
import Progress from './Progress.jsx';

const synth = 'speechSynthesis' in window ? window.speechSynthesis : null;

export default function Reader({ stage, title, image, sentences, nextUrl }) {
  const [index, setIndex] = useState(0);
  const [speaking, setSpeaking] = useState(false);
  const [micOn, setMicOn] = useState(false);
  const [feedback, setFeedback] = useState('');
  const dialog = useRef(null);
  const utterance = useRef(null);

  const total = sentences.length;
  const last = index === total - 1;

  function stopSpeech() {
    utterance.current = null;
    if (synth) synth.cancel();
    setSpeaking(false);
  }

  useEffect(() => {
    window.addEventListener('pagehide', stopSpeech);
    return () => window.removeEventListener('pagehide', stopSpeech);
  }, []);

  // Read the sentence aloud as a sample
  function listen() {
    if (!synth) {
      setFeedback('Listening is not supported in this browser.');
      return;
    }
    if (speaking) {
      stopSpeech();
      return;
    }
    setMicOn(false);
    synth.cancel();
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

  // Placeholder, no voice recognition yet
  function toggleMic() {
    if (!micOn) stopSpeech();
    setFeedback(micOn ? 'Voice check is not connected yet.' : '');
    setMicOn(!micOn);
  }

  function stopAll() {
    stopSpeech();
    setMicOn(false);
  }

  function next() {
    stopAll();
    if (last) {
      location.href = nextUrl;
      return;
    }
    setFeedback('');
    setIndex(index + 1);
  }

  function exit() {
    stopAll();
    dialog.current.showModal();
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
          <div className="picture" aria-label="Story picture">
            {image ? <img src={image} alt="" /> : <span>Story picture</span>}
          </div>

          <div className="text">
            {index > 0 && (
              <p className="prev">
                <span className="tick" aria-hidden="true">✓</span>
                <span>{sentences[index - 1]}</span>
              </p>
            )}
            <p className="current">{sentences[index]}</p>
            {!last && <p className="upcoming" aria-hidden="true">{sentences[index + 1]}</p>}
            <p className="feedback" aria-live="polite">{feedback}</p>
          </div>
        </section>

        <section className="controls">
          <button className="btn btn--side" type="button" aria-pressed={speaking} onClick={listen}>
            {speaking ? 'Stop' : 'Listen'}
          </button>

          <div className="mic-wrap">
            <button className="mic" type="button" aria-pressed={micOn} aria-label="Microphone"
              onClick={toggleMic}>MIC</button>
            <span className="mic-hint">
              {micOn ? 'Mic on. Tap again when done' : 'Tap, then read the sentence aloud'}
            </span>
          </div>

          <button className="btn btn--side" type="button" onClick={next}>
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
