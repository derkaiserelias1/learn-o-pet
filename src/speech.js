// Microphone and speech-to-text. To change engines, keep these two exports:
//   startRecording(onStop) -> { stop, cancel }   onStop(blob, heardSound)
//   transcribe(blob) -> text

const SILENCE_MS = 2500; // pause that ends a recording once the child has spoken
const NO_SPEECH_MS = 8000;
const MAX_MS = 20000;
const LOUD = 0.02;

export async function startRecording(onStop) {
  const stream = await navigator.mediaDevices.getUserMedia({
    audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
  });
  const type = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus']
    .find((t) => MediaRecorder.isTypeSupported(t));
  const recorder = new MediaRecorder(stream, type ? { mimeType: type } : undefined);
  const chunks = [];
  let cancelled = false;
  let heardSound = false;

  const audio = new AudioContext();
  audio.resume();
  const meter = audio.createAnalyser();
  audio.createMediaStreamSource(stream).connect(meter);
  const samples = new Float32Array(meter.fftSize);
  const began = Date.now();
  let lastSound = began;

  const timer = setInterval(() => {
    meter.getFloatTimeDomainData(samples);
    const level = Math.sqrt(samples.reduce((n, x) => n + x * x, 0) / samples.length);
    const now = Date.now();
    if (level > LOUD) {
      heardSound = true;
      lastSound = now;
    }
    if (now - lastSound > (heardSound ? SILENCE_MS : NO_SPEECH_MS) || now - began > MAX_MS) stop();
  }, 100);

  function stop() {
    if (recorder.state !== 'inactive') recorder.stop();
  }

  recorder.ondataavailable = (e) => chunks.push(e.data);
  recorder.onstop = () => {
    clearInterval(timer);
    stream.getTracks().forEach((t) => t.stop());
    audio.close();
    if (!cancelled) onStop(new Blob(chunks, { type: recorder.mimeType }), heardSound);
  };
  recorder.start();

  return { stop, cancel() { cancelled = true; stop(); } };
}

export async function transcribe(blob) {
  const r = await fetch('transcribe.php', {
    method: 'POST',
    headers: { 'Content-Type': blob.type },
    body: blob,
  });
  const data = await r.json();
  if (!data.ok) throw new Error(data.error);
  return data.text;
}
