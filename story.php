<?php
// Shared data for Stage 4. Used by index.php (reading) and questions.php (quiz).
// Later this can come from a database.
//
// Question mix: 2 literal, 2 inferential, 1 critical.
//   literal     - answer is explicitly stated in the text (remembering, identifying)
//   inferential - answer is implied through clues in the text (analyzing, concluding)
//   critical    - answer is outside the text, in the reader's own mind (judging, evaluating)
// 'qar' is the label shown to the learner (Question-Answer Relationship).
// 'answer' is the index (0-3) of the correct option (multiple-choice only).
// 'format' => 'open' makes a typed-answer question with no options.

return [
    'stage' => 4,
    'title' => 'The Lost Kite',
    'image' => null, // e.g. 'img/kite.jpg'; null shows the placeholder box
    // Pictures for the beginning, middle and end (see images.php)
    'image_search' => [['kite flying', 'kite'], ['tree landscape', 'tree hill'], ['park bench', 'playground']],
    'sentences' => [
        'Ana had a new red kite.',
        'Ana ran to the park with her kite.',
        'The wind was strong and cold.',
        'The kite went up, up, up.',
        'Then the string slipped from her hand.',
        'The wind took the kite over the tall tree.',
        'Ana looked for it near the tall tree.',
        'A boy named Ben found it and gave it back to her.',
    ],
    'questions' => [
        [
            'type'    => 'literal',
            'qar'     => 'Right There',
            'text'    => "What color was Ana's new kite?",
            'options' => ['Blue', 'Red', 'Green', 'Yellow'],
            'answer'  => 1,
            'hints'   => [
                'Read the first sentence of the story again.',
                'Look for the color word in the sentence about Ana’s new kite.',
            ],
            'explain' => 'The first sentence says Ana had a new red kite.',
        ],
        [
            'type'    => 'literal',
            'qar'     => 'Think and Search',
            'text'    => 'What did Ana do after the wind took her kite?',
            'options' => [
                'She went home.',
                'She asked her brother for help.',
                'She looked for it near the tall tree.',
                'She bought a new kite.',
            ],
            'answer'  => 2,
            'hints'   => [
                'Read the part about the tall tree again.',
                'Find what Ana did after the kite flew over the tall tree.',
            ],
            'explain' => 'The wind took the kite over the tall tree, and Ana looked for it there.',
        ],
        [
            'type'    => 'inferential',
            'qar'     => 'Author and Me',
            'text'    => 'How did Ana most likely feel when the kite flew away?',
            'options' => ['Worried', 'Bored', 'Sleepy', 'Proud'],
            'answer'  => 0,
            'hints'   => [
                'Think about how you feel when you lose something you love.',
                'Ana looked for her kite, so it mattered to her.',
            ],
            'explain' => 'Ana had a new kite and went looking for it, so she was most likely worried.',
        ],
        [
            'type'    => 'inferential',
            'qar'     => 'Author and Me',
            'text'    => 'Why do you think Ana ran to the park?',
            'options' => [
                'To buy ice cream',
                'To fly her new kite',
                'To meet her teacher',
                'To take a nap',
            ],
            'answer'  => 1,
            'hints'   => [
                'Think about what Ana took with her to the park.',
                'A kite needs wind and open space to fly.',
            ],
            'explain' => 'The story does not say why, but Ana brought her new kite and the park has open space and wind.',
        ],
        [
            'type'        => 'critical',
            'format'      => 'open', // typed answer, no right or wrong for now
            'qar'         => 'On My Own',
            'text'        => 'Do you think it was a good choice for Ben to give the kite back to Ana? Why or why not?',
            'placeholder' => 'Type your answer here…',
            'thanks'      => 'Thank you for sharing your thinking. There is no one right answer here.',
        ],
    ],
];
