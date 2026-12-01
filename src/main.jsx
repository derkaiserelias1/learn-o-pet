import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import Reader from './Reader.jsx';
import MakingStory from './MakingStory.jsx';
import Quiz from './Quiz.jsx';

// Each PHP page sets either window.STORY (index.php) or window.QUIZ (questions.php).
let page = <Reader {...window.STORY} />;
if (window.QUIZ) page = <Quiz {...window.QUIZ} />;
else if (window.MAKING) page = <MakingStory />;

createRoot(document.getElementById('root')).render(<StrictMode>{page}</StrictMode>);
