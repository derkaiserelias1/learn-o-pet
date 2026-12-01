import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import Reader from './Reader.jsx';
import Quiz from './Quiz.jsx';

// Each PHP page sets either window.STORY (index.php) or window.QUIZ (questions.php).
const page = window.QUIZ ? <Quiz {...window.QUIZ} /> : <Reader {...window.STORY} />;

createRoot(document.getElementById('root')).render(<StrictMode>{page}</StrictMode>);
