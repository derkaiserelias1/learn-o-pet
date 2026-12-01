# Changelog

## 0.5.0 - Story pictures

- Up to three Pixabay drawings per story (beginning, middle, end), with artist credits
- Skips photos and pictures Pixabay marks as AI-made; downloads are saved and reused
- Pictures fill the box and share one filter
- Added SQLite story pool code, switched off by default

Known limits:
- Picture matches vary and need review before students use them
- The story pool has not been run and needs login and teacher pages
- Read-aloud has no recorded real-voice test

## 0.4.0 - Read aloud

- The mic now checks reading with Groq Whisper and moves on when every word is recognized
- Accepts common Filipino English sounds; offers the next sentence after 3 tries
- Saved results include tries and words not recognized; audio is never stored by the site
- AI stories are aimed at Grade 3 students in the Philippines

## 0.3.0 - AI stories

- Stories, questions, answers and hints can be written by AI (Groq)
- Responses are checked and parsed; bad ones fall back to The Lost Kite
- Added a New story button; saved results record the story title and source

## 0.2.0 - React and Vite

- Reading and quiz pages now run on React 19, built with Vite into `dist/app.js`
- PHP still serves pages, holds story data and saves results
- Removed `script.js`, `questions.js` and the quiz version label

## 0.1.0 - Original

- PHP, HTML and plain JavaScript site
