import { useEffect, useRef } from 'react';

// Shown while the server asks the AI for a story, then the page reloads with it.
export default function MakingStory() {
  const started = useRef(false);

  useEffect(() => {
    if (started.current) return;
    started.current = true;
    fetch('generate.php', { method: 'POST' })
      .then((r) => { location.replace(r.ok ? 'index.php' : 'index.php?builtin=1'); })
      .catch(() => { location.replace('index.php?builtin=1'); });
  }, []);

  return (
    <main className="app app--center">
      <section className="card done" role="status">
        <h1>Making your story…</h1>
        <p>This can take a few seconds.</p>
      </section>
    </main>
  );
}
