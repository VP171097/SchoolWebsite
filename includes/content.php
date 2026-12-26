<?php
/** Editable page content. Items marked "confirm" should be checked by the school before launch. */
return [
    'pillars' => [
        ['i-book',  'Active learning',      'Children ask, build and try things out. Lessons start from a question, not a page number.', '#2f4bff'],
        ['i-bulb',  'Skill development',    'Communication, teamwork and problem solving are practised in class, every week.',             '#e6a100'],
        ['i-chart', 'Academic growth',      'Clear goals for each child and regular check-ins, so progress is never a surprise.',          '#19b28a'],
        ['i-heart', 'Holistic development', 'Sport, art, yoga and values sit alongside academics, not after them.',                         '#ff5d73'],
    ],

    // Day timeline for the hero scene. Times are minutes after midnight. Edit to match the real timetable (confirm).
    'day' => [
        ['t' => '07:30', 'title' => 'Gates open',            'text' => 'Children arrive, and the day starts with a calm walk to class.'],
        ['t' => '08:00', 'title' => 'Morning assembly',      'text' => 'Prayer, news and a thought for the day, together on the ground.'],
        ['t' => '08:30', 'title' => 'Learning blocks',       'text' => 'Core subjects through discussion, practice and hands-on work.'],
        ['t' => '10:30', 'title' => 'Break and play',        'text' => 'Lunch, fresh air and time to be a child.'],
        ['t' => '11:15', 'title' => 'Skills and activities', 'text' => 'Art, music, sport, yoga and clubs round out the day.'],
        ['t' => '13:15', 'title' => 'Reflection',            'text' => 'Children note what they learned and what to try tomorrow.'],
        ['t' => '13:45', 'title' => 'Home time',             'text' => 'Dismissal at 2:00 pm, with every child handed over safely.'],
    ],

    // Campus spaces (confirm each against the actual campus before launch).
    'spaces' => [
        ['i-screen',  'Classrooms',          'Bright rooms set up for group work and discussion.',          'span2'],
        ['i-book',    'Library',             'A reading corner that children are encouraged to borrow from.', ''],
        ['i-flask',   'Science and computer labs', 'Experiments and screens used for making, not just watching.', ''],
        ['i-ball',    'Playground',          'Open space for sport, games and morning assembly.',            'span2'],
        ['i-palette', 'Art and music',       'Space for drawing, craft, song and performance.',              ''],
        ['i-shield',  'Safe campus',         'Gate control and staff supervision through the school day.',   ''],
    ],

    // Real sequence from the admission process.
    'steps' => [
        ['Enquiry',          'Interested parents can make an enquiry about admission by visiting the school or contacting us through phone or email.'],
        ['Registration',     'The next step is to fill out the registration form, which is available online or at the school office.'],
        ['Assessment',       'Once the registration form is submitted, children may be called for an assessment or interaction with the school authorities to understand their academic and social skills.'],
        ['Admission',        'Based on the assessment, an admission offer is made to eligible candidates.'],
        ['Documentation',    'If the admission offer is accepted, parents submit all the required documents, including the child\'s birth certificate, transfer certificate (if applicable), and other relevant documents.'],
        ['Payment of fees',  'The final step is to pay the admission and tuition fees as specified by the school.'],
    ],
    'documents' => [
        'Birth certificate of the child',
        'Transfer certificate from the previous school (if applicable)',
        'Report card of the last class attended',
        'Passport size photographs: 4 of the child, 1 each of the parents',
        'Aadhaar card of the child and both parents',
        'Address proof',
        'Immunisation or health record',
        'Category certificate, special-needs reports or guardianship papers, only if applicable',
    ],

    'leaders' => [
        ['Mr. Veer Pal Singh',  'Founder',   'VP', '#2f4bff'],
        ['Mr. Chaman Yadav',    'Chairman',  'CY', '#19b28a'],
        ['Mr. Som Prakash Sharma', 'Principal', 'SS', '#ff5d73'],
    ],

    'faq' => [
        ['What are the school hours?', 'The school runs Monday to Saturday, 7:30 am to 2:00 pm. Sunday is closed.'],
        ['How do I apply?', 'Send an enquiry from this page or call the office. The admissions team will guide you through registration, assessment and documents.'],
        ['Which documents do I need?', 'A birth certificate, and a transfer certificate if your child is coming from another school. The office will confirm anything else at registration.'],
        ['Can we visit the campus before applying?', 'Yes. Choose a visit date in the enquiry form and the office will confirm a time with you.'],
        ['Where can I find fee details?', 'The admissions office shares the current fee structure when you enquire. Call or send the form and ask for it.'],
        ['Is there a parent app?', 'A parent app for attendance, homework, fees and notices is being planned. The screens on this page show what it will look like.'],
    ],

    'events' => [
        ['Hindi Diwas',         'Poems, speeches and stories celebrating the language.'],
        ['Sports and activities','Field games and team events through the year.'],
        ['International Yoga Day','Breathing, balance and a calm start for every class.'],
    ],
];
