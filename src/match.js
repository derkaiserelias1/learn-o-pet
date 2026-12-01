// Compares what was heard with the words of a sentence. Lenient on purpose:
// Filipino English sounds (p/f, b/v, t or d/th, dropped endings) are accepted.

const NUMBERS = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];
const SOUND_ALIKES = [
  ['the', 'da', 'de'], ['a', 'uh'], ['red', 'read'], ['to', 'too', 'two'], ['for', 'four'],
  ['see', 'sea'], ['son', 'sun'], ['there', 'their', 'theyre'], ['ate', 'eight'],
  ['blue', 'blew'], ['new', 'knew'], ['no', 'know'], ['right', 'write'], ['hear', 'here'],
  ['one', 'won'], ['by', 'buy', 'bye'], ['would', 'wood'], ['flower', 'flour'], ['its', 'its'],
];

export function normalize(word) {
  const w = word.toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');
  return NUMBERS[Number(w)] && /^\d+$/.test(w) ? NUMBERS[Number(w)] : w;
}

function soundKeys(w) {
  const base = w.replace(/ph/g, 'f').replace(/f/g, 'p').replace(/v/g, 'b').replace(/z/g, 's');
  return ['t', 'd'].map((x) => base.replace(/th/g, x).replace(/(.)\1+/g, '$1'));
}

function offByOne(a, b) {
  if (Math.abs(a.length - b.length) > 1) return false;
  let i = 0;
  while (i < a.length && a[i] === b[i]) i++;
  return a.slice(i + 1) === b.slice(i + 1) || a.slice(i) === b.slice(i + 1) || a.slice(i + 1) === b.slice(i);
}

export function sameWord(target, heard) {
  if (!target || !heard) return false;
  if (target === heard) return true;
  if (SOUND_ALIKES.some((g) => g.includes(target) && g.includes(heard))) return true;
  const targets = [target];
  if (target.length >= 4 && /[^aeiouy]{2}$/.test(target)) targets.push(target.slice(0, -1));
  const heardKeys = soundKeys(heard);
  if (targets.some((t) => soundKeys(t).some((k) => heardKeys.includes(k)))) return true;
  return target.length >= 6 && offByOne(target, heard);
}

// words: the sentence's words. done: indexes already recognized.
// Returns every recognized index, matching the missing words in reading order.
export function matchWords(words, done, transcript) {
  const todo = words.map((_, i) => i).filter((i) => !done.includes(i));
  const heard = transcript.split(/[\s\-–—]+/).map(normalize).filter(Boolean);
  const target = todo.map((i) => normalize(words[i]));

  // Longest common subsequence, so extra words and repeats do no harm
  const len = Array.from({ length: target.length + 1 }, () => Array(heard.length + 1).fill(0));
  for (let a = target.length - 1; a >= 0; a--) {
    for (let b = heard.length - 1; b >= 0; b--) {
      len[a][b] = sameWord(target[a], heard[b])
        ? len[a + 1][b + 1] + 1
        : Math.max(len[a + 1][b], len[a][b + 1]);
    }
  }
  const found = [...done];
  for (let a = 0, b = 0; a < target.length && b < heard.length;) {
    if (sameWord(target[a], heard[b]) && len[a][b] === len[a + 1][b + 1] + 1) {
      found.push(todo[a]);
      a++; b++;
    } else if (len[a + 1][b] >= len[a][b + 1]) a++;
    else b++;
  }
  return found;
}
