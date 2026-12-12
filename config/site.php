<?php

/*
|--------------------------------------------------------------------------
| Public site content
|--------------------------------------------------------------------------
|
| Every piece of editable homepage content lives here, so sections can be
| updated (or later moved to the database / an admin module) without
| touching Blade markup. Values are plain text: they are always escaped on
| output. Multi-line headings are arrays of lines joined with <br>.
|
| Links to pages that are not built yet use "#" placeholders (see README).
| Images are paths relative to /public.
|
*/

return [

    'name' => 'Max Arthur Macauliffe Public School',
    'short_name' => 'M.A.M.',
    'locality' => 'Samrala',

    'seo' => [
        'title' => 'Max Arthur Macauliffe Public School',
        'description' => 'Max Arthur Macauliffe Public School, Samrala',
        'og_image' => 'images/site/hero.jpg',
        'locale' => 'en_IN',
    ],

    'contact' => [
        'email' => 'samrala.mam@gmail.com',
        'phone_display' => '0162-8263853',
        'phone_topbar' => '01628-263853',
        'phone_href' => 'tel:01628263853',
        'address' => 'Chandigarh Road Bondli – Samrala, Distt, Ludhiana, Punjab 141114',
        'whatsapp_url' => '#',
    ],

    'social' => [
        'links' => [
            ['label' => 'Facebook', 'url' => '#', 'icon' => 'facebook'],
            ['label' => 'X', 'url' => '#', 'icon' => 'x'],
            ['label' => 'Instagram', 'url' => '#', 'icon' => 'instagram'],
            ['label' => 'LinkedIn', 'url' => '#', 'icon' => 'linkedin'],
        ],
    ],

    'topbar' => [
        'tagline' => 'CBSE Affiliated School · Samrala, Punjab',
        'links' => [
            ['label' => 'School profile', 'url' => '#'],
            ['label' => 'Resume', 'url' => '/resume'],
            ['label' => 'Online Registration', 'url' => '#'],
            ['label' => 'Alumni Registration Form', 'url' => '#footer'],
            ['label' => 'Mandatory Public Disclosure', 'url' => '#'],
        ],
        'erp_url' => '#',
    ],

    'navigation' => [
        // "School" dropdown on desktop; also the body of the mobile menu.
        'school_menu' => [
            ['label' => 'About School', 'url' => '/about'],
            ['label' => 'Our Inspiration', 'url' => '/inspiration'],
            ['label' => 'Our Visionary Leader', 'url' => '/visionary-leader'],
            ['label' => 'Our Vision & Mission', 'url' => '/vision-mission'],
            ['label' => 'Principal Message', 'url' => '/principal-message'],
            ['label' => 'School Objectives', 'url' => '/school-objectives'],
            ['label' => 'Our Syllabus', 'url' => '/school-objectives#syllabus'],
            ['label' => 'Admission Rules', 'url' => '/admission-rules'],
            ['label' => 'App Assistance', 'url' => '/app-assistance'],
            ['label' => 'Alumni', 'url' => '/alumni'],
            ['label' => 'Contact Us', 'url' => '/contact'],
        ],
        'main' => [
            ['label' => 'Admissions', 'url' => '#admission'],
            ['label' => 'Academics', 'url' => '#'],
            ['label' => 'Campus Life', 'url' => '#'],
            ['label' => 'Results', 'url' => '#news'],
            ['label' => 'Notices', 'url' => '#news'],
        ],
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
        'mobile_cta' => ['label' => 'Apply for admission', 'url' => '#'],
    ],

    'hero' => [
        'image' => 'images/site/hero.jpg',
        'image_alt' => 'Students learning at Max Arthur Macauliffe Public School',
        'crest_alt' => 'Max Arthur Macauliffe Public School crest',
        'title' => ['Learning with', 'purpose.'],
        'text' => 'A welcoming CBSE learning community committed to academic growth, strong values and the development of every child.',
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
    ],

    'about' => [
        'image' => 'images/site/about.png',
        'image_alt' => 'School campus and students',
        'title_prefix' => 'WELCOME TO',
        'title_highlight' => ['MAX', 'ARTHUR MACAULIFFE'],
        'title_suffix' => 'SCHOOL',
        'lead' => 'At Max Arthur Macauliffe Public School, education brings together purposeful academics and the habits that help children thrive: curiosity, responsibility, communication and perseverance.',
        'text' => 'Our learning environment encourages students to participate, ask questions and become thoughtful members of their community. Families can use this website to stay connected with academic resources and everyday school information.',
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
    ],

    'academics' => [
        'eyebrow' => 'Academic journey',
        'title' => ['Learning through every stage'],
        'text' => 'A curriculum guided by CBSE requirements and enriched through participation, inquiry and practical learning.',
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
        'stages' => [
            ['number' => '01', 'title' => 'Foundational years', 'text' => 'A curriculum guided by CBSE requirements and enriched through participation, inquiry and practical learning.', 'url' => '#'],
            ['number' => '02', 'title' => 'Primary school', 'text' => 'Building strong foundations in literacy, numeracy, observation, creativity and independent habits.', 'url' => '#'],
            ['number' => '03', 'title' => 'Middle school', 'text' => 'Deepening subject understanding while developing collaboration, communication and critical thinking.', 'url' => '#'],
            ['number' => '04', 'title' => 'Senior school', 'text' => 'Focused academic preparation, responsibility and support for informed next steps.', 'url' => '#'],
        ],
    ],

    'campus' => [
        'eyebrow' => 'Campus life',
        'title' => ['Room to discover who', 'you can become'],
        'text' => 'Co-curricular experiences support the whole child and turn everyday participation into confidence.',
        'image' => 'images/site/campus-life.jpg',
        'image_alt' => 'Students taking part in campus activities',
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
        'principles' => [
            ['title' => 'Leadership & responsibility', 'text' => 'Opportunities to take initiative and contribute.'],
            ['title' => 'Communication & expression', 'text' => 'Discussion, presentation and collaboration.'],
            ['title' => 'Environment & community', 'text' => 'Awareness, care and responsible action.'],
        ],
    ],

    'news' => [
        'eyebrow' => 'Stay informed',
        'title' => ['Latest', 'from M.A.M.'],
        'text' => 'School notices, family updates and stories from our learning community.',
        'cta' => ['label' => 'Apply for admission', 'url' => '#admission'],
        'items' => [
            ['icon' => 'images/site/news-school-update.png', 'category' => 'School update', 'title' => 'Stay up to date with the latest news, important announcements, upcoming events, academic updates', 'date' => '18 Apr', 'url' => '#'],
            ['icon' => 'images/site/news-activity.png', 'category' => 'Activity', 'title' => 'Stay up to date with the latest news, important announcements, upcoming events, academic updates', 'date' => '27 Sep', 'url' => '#'],
            ['icon' => 'images/site/news-student-life.png', 'category' => 'Student life', 'title' => 'Stay up to date with the latest news, important announcements, upcoming events, academic updates', 'date' => '29 Sep', 'url' => '#'],
        ],
    ],

    'principal' => [
        'image' => 'images/site/principal.jpg',
        'image_alt' => 'Principal of Max Arthur Macauliffe Public School',
        'kicker' => 'Max Arthur Macauliffe Public School · Samrala',
        'title' => ['FROM THE DESK OF', 'PRINCIPAL'],
        'paragraphs' => [
            'School is committed to give its pupils a strong foundation in a nurturing environment. One that will allow their natural gifts to unfold and make learning pleasurable. We look forward to enrich your child’s learning years with interactive education.',
            'School is always a place where one receives training for life, where effective, meaningful and joyful learning takes place.',
            'It is here that we begin to learn our lesson of life to accept challenges, face competition to traditional Indian values and culture for children to keep connect with their identity but we also recognize the need for a global perspective in life.',
            'M.A.M Public School aim is not only to pursue academic excellence but also to motivate our students to be life long learners, critical thinkers and productive members of an ever changing global society.',
        ],
    ],

    'birthdays' => [
        'eyebrow' => 'Celebrating our community',
        'title' => ['Students & Staff Birthdays'],
        'text' => 'Warm wishes to members of our school community celebrating today.',
        'people' => [
            ['name' => 'Gurleen Kaur', 'role' => 'Student', 'photo' => 'images/site/birthday-gurleen-kaur.png'],
            ['name' => 'Arshdeep Singh', 'role' => 'Student', 'photo' => 'images/site/birthday-arshdeep-singh.png'],
            ['name' => 'Harpreet Singh', 'role' => 'Staff', 'photo' => 'images/site/birthday-harpreet-singh.png'],
            ['name' => 'Manveer Singh', 'role' => 'Staff', 'photo' => 'images/site/birthday-manveer-singh.png'],
        ],
    ],

    'gallery' => [
        'eyebrow' => 'School gallery',
        'title' => ['Learning through every stage'],
        'text' => 'A curriculum guided by CBSE requirements and enriched through participation, inquiry and practical learning.',
        'cta' => ['label' => 'View All Galleries', 'url' => '#'],
        'images' => [
            ['src' => 'images/site/gallery-1.jpg', 'alt' => 'Students learning together'],
            ['src' => 'images/site/gallery-2.jpg', 'alt' => 'Student at a school activity'],
            ['src' => 'images/site/gallery-3.jpg', 'alt' => 'Students in class'],
            ['src' => 'images/site/gallery-4.jpg', 'alt' => 'Student using a computer'],
        ],
    ],

    'admission' => [
        'image' => 'images/site/admission.jpg',
        'image_alt' => 'School activity',
        'title' => ['Learning through every stage'],
        'text' => 'A curriculum guided by CBSE requirements and enriched through participation, inquiry and practical learning.',
        'cta' => ['label' => 'Apply for admission', 'url' => '#'],
    ],

    /*
    |----------------------------------------------------------------------
    | About page (/about)
    |----------------------------------------------------------------------
    | Paragraph text may use **double asterisks** for bold; everything else
    | is escaped.
    */
    'about_page' => [
        'title' => 'About School',
        'meta_description' => 'History of Max Arthur Macauliffe Public School, Samrala: founded in 2000, CBSE affiliated, managed by S. Jagir Singh Charitable Trust.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'about_history' => [
        'title' => 'HISTORY',
        'paragraphs' => [
            'Max Arthur Macauliffe Public School, situated in Samrala, Ludhiana, Punjab was established in 2000 and officially opened its doors on March 2001. It is a co-educational institution affiliated with the Central Board of Secondary Education and is managed by S. Jagir Singh Charitable Trust and is named after Max Arthur Macauliffe, a renowned English translator of Sikh Scriptures and historian of early Sikhism. Sant Tirath Singh Ji Sewa Panthi head of Bhai Kanahiya Sect laid foundation of this Institute on 10th March, 2000, where Sant Ji spoke only about Macauliffe and the education standard of the western world.',
            'Initially the school was started with just 6 rooms, having 18 students and Admin Block. Despite the limited resources, the school’s founders were driven by a passion for providing quality education and promoting values. The school got affiliated to the CBSE in year 2013 upto class 10 and in year 2015 for class XI & XII.',
            '**S. Davinder Singh s/o S. Jagir Singh** articulated the school’s mission to provide quality education that integrates modern pedagogical methods with a rich cultural and spiritual heritage of Sikhism.',
            'By adopting Macauliffe’s name the school aims to embody Macauliffe’s commitment to education, Cultural understanding and the dissemination of Sikh philosophy. It serves as a tribute to his efforts in bringing Sikhism to the attention of the western world.',
        ],
        'image' => 'images/site/about-history.jpg',
        'image_alt' => 'Historic school building',
    ],

    'about_education' => [
        'title' => 'OUR EDUCATION SYSTEM',
        'paragraphs' => [
            'M. A. M. Public School is affiliated with “Central Board of Secondary Education (CBSE),” a widely recognized and highly regarded school board in the country. We provide an effective framework for educational balanced, rigorously-taught and monitored curriculum.',
            'As students advance through the school, we ensure that their needs are met across subject and year groups, through progressive and continuous assessment and review.',
        ],
        'icon' => 'images/site/icon-book.svg',
    ],

    /*
    |----------------------------------------------------------------------
    | Our Inspiration page (/inspiration)
    |----------------------------------------------------------------------
    */
    'inspiration_page' => [
        'title' => 'Our Inspiration',
        'meta_description' => 'Max Arthur Macauliffe (1838–1913), translator of the Sikh scriptures and historian of early Sikhism, after whom the school is named.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'inspiration_profile' => [
        'title' => 'Our Inspiration',
        'paragraphs' => [
            'Max Arthur Macauliffe (11 September 1838-15 March 1913), an English translator of the Sikh scriptures and historian of early Sikhism, was born on September 11, 1838, at Newcastle West, Limerick Country, Ireland. He was the first author to bring the Sikh faith to the attention of the educated intelligencia of western world.',
            '**Translator of Sikh Scriptures:-** The focus of Macauliffe’s life was in his work as translator and interpreter of Sikhism to the English-Speaking world. His interest in Sikhism was sparked by attending a Diwali Celebration in Amritsar, shortly after arriving in Punjab. He undertook a study of Sikhism and especially of the hymns of the Gurus.',
            '**Place of Honour:-** Macauliffe will always occupy an honoured place in the hall of fame of the Sikhs. He translated portions from their scriptures with rare love and devotion and identified himself completely with their heritage and destiny.',
        ],
        'image' => 'images/site/macauliffe-portrait.jpg',
        'image_alt' => 'Portrait of Max Arthur Macauliffe',
    ],

    /*
    |----------------------------------------------------------------------
    | Our Visionary Leader page (/visionary-leader)
    |----------------------------------------------------------------------
    */
    'leader_page' => [
        'title' => 'Our Visionary Leader',
        'meta_description' => 'Late S. Jagir Singh (1913–2004), who founded the S. Jagir Singh Charitable Trust in 1980 and laid the foundation of Max Arthur Macauliffe Public School.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'leader_profile' => [
        'image' => 'images/site/leader-jagir-singh.jpg',
        'image_alt' => 'Late S. Jagir Singh',
        'name' => 'Late. S. Jagir Singh',
        'dates' => '27 June 1913 To 16 Feb 2004',
        'title' => 'Dear Parents & Students,',
        'intro' => [
            'Greetings from Max Arthur Macauliffe Public School, Samrala!',
        ],
        'quote' => '“I expect to pass through life but Once. if therefore, there be any kindness I can show or anything good I can do for my fellow beings, Let me do it now for I shall not pass this again…….',
        'paragraphs' => [
            'Late Sardar Jagir Singh Ji took a clue from these lines and established a Charitable Trust in 1980 and laid the foundation stone of Max Arthur Macauliffe Public School. He had an intense desire to make an institute which could be comparable with the western world, in the field of education and development.',
            'The interest & mission of the Trust confines not only to the educational Arena but aspires to traverse beyond, to the field of sports and Medicare system in rural Punjab.',
        ],
    ],

    'leader_prayer' => [
        'title' => 'A Pray for all',
        'text' => 'May your footprints on the sands of time Be a Beacon to the lost mind, And your good work like a distant chime Let us know where we can find…….',
        'icon' => 'images/site/icon-praying-hands.svg',
    ],

    /*
    |----------------------------------------------------------------------
    | Our Vision & Mission page (/vision-mission)
    |----------------------------------------------------------------------
    */
    'vision_page' => [
        'title' => 'Our Vision & Mission',
        'meta_description' => 'The vision and mission of Max Arthur Macauliffe Public School, Samrala: value based education that blends a modern outlook with a rich value system.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'vision_statement' => [
        'title' => 'Our Vision-Focusing Future',
        'highlight' => 'To create new benchmarks in the field of value based education that blend modern outlook with a rich value system',
        'paragraphs' => [
            'To bring about holistic development in each student so that they not only become a leader in their professional life but learn to beautifully strike a balance between their personal and professional life.',
            'To create empowered global citizens who think creatively and laterally, citizens who think beyond the regular and citizen who are self-motivated and self-directed.',
        ],
        'image' => 'images/site/vision-students.jpg',
        'image_alt' => 'Students celebrating academic achievement',
    ],

    'mission_statement' => [
        'title' => 'Our Mission',
        'highlight' => 'Enjoy the pleasure of winning but also learn to lose with grace',
        'paragraphs' => [
            'We at M. A. M. are on the mission of creating individuals who are confident about their potential and are goal oriented, sensitive to their environment and compassionate toward others.',
            'Our aim is to help a child realize his/her inner strength and give him a conducive environment to grow and evolve as a good social being and a global citizen.',
        ],
        'image' => 'images/site/mission-student.jpg',
        'image_alt' => 'Student honoring a teacher',
    ],

    /*
    |----------------------------------------------------------------------
    | Principal Message page (/principal-message)
    |----------------------------------------------------------------------
    | Same template as the homepage's "principal" block, with its own text.
    */
    'principal_page' => [
        'title' => 'Principal Message',
        'meta_description' => 'A message from the Principal of Max Arthur Macauliffe Public School, Samrala, to parents and students.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'principal_page_message' => [
        'image' => 'images/site/principal.jpg',
        'image_alt' => 'Principal seated in her office',
        'kicker' => 'Max Arthur Macauliffe Public School · Samrala',
        'title' => ['FROM THE DESK OF', 'PRINCIPAL'],
        'paragraphs' => [
            'Dear Parents Greetings from Max Arthur Macauliffe Public School, Samrala! Thank you for choosing Max Arthur Macauliffe Public School for your children.',
            'School is committed to give its pupils a strong foundation in a nurturing environment. One that will allow their natural gifts to unfold and make learning pleasurable.',
            'School is always a place where one receives training for life, where effective, meaningful and joyful learning takes place.',
            'M.A.M Public School aim is not only to pursue academic excellence but also to motivate our students to be life long learners, critical thinkers and productive members of an ever changing global society.',
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | School Objectives page (/school-objectives)
    |----------------------------------------------------------------------
    */
    'objectives_page' => [
        'title' => 'School Objectives',
        'meta_description' => 'Objectives, curriculum and CBSE syllabus of Max Arthur Macauliffe Public School, Samrala.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'objectives_list' => [
        'title' => 'School Objectives',
        'points' => [
            'To Raise achievement of all students in Academics and sports.',
            'To improve the Health and Wellness of Maxians Family.',
            'To promote Innovation focusing on best practices and quality efforts.',
            'To build strong Relationship among students, parents teachers and management.',
            'To provide a safe and secure environment for all in the school.',
            'To promote Globally competitive, High-tech and Environment Friendly Education.',
        ],
        'image' => 'images/site/about.png',
        'image_alt' => 'School children on campus',
    ],

    'objectives_curriculum' => [
        'title' => 'The Curriculum',
        'text' => 'Our curriculum motivates a Child to See, Observe & explore his inner strength. He is encouraged to adopt himself to the school environment and is nurtured to adjust with the surroundings and peer group.',
        'icon' => 'images/site/icon-curriculum.svg',
    ],

    'objectives_syllabus' => [
        'title' => 'Our Syllabus',
        'points' => [
            'We follow the prescribed syllabus of CBSE.',
            'It follows an integrated use of technology and knowledge of books.',
            'Students are exposed to a wide spectrum of knowledge.',
            'Focus on modern pedagogy to reduce rote-learning.',
        ],
        'image' => 'images/site/syllabus-outdoor.jpg',
        'image_alt' => 'Students attending an outdoor lesson',
    ],

    /*
    |----------------------------------------------------------------------
    | Admission Rules page (/admission-rules)
    |----------------------------------------------------------------------
    */
    'admission_rules_page' => [
        'title' => 'Admission Rules',
        'meta_description' => 'Academics, admission regulations and documents required for admission at Max Arthur Macauliffe Public School, Samrala.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'admission_rules' => [
        'sections' => [
            [
                'title' => 'ACADEMICS',
                'text' => [
                    'The school is affiliated to the Central Board of Secondary Education, New Delhi (CBSE) for all India Senior Secondary School Certificate Examination. The medium of instruction is English but Regional & National language i.e. Punjabi and Hindi are taught as compulsory subjects. Though first priority is given to high proficiency in students, not least important is the development of Physical fitness, qualities of creativeness and aesthetic appreciation.',
                ],
                'list_style' => 'bullets',
                'points' => [],
            ],
            [
                'title' => 'ADMISSION REGULATIONS',
                'text' => [],
                'list_style' => 'bullets',
                'points' => [
                    'Admission is open to boys and girls irrespective of caste, creed, religion or Social Status provided they are mentally and physically fit.',
                    'Eligibility for admission to Nursery class is 2 years & 6 months and for Lower Kinder Garten (L.K.G.) is 3 years and 6 months.',
                    'Great emphasis is laid on child’s total need of re-creational, social and educational activities through Play Way method.',
                    'Admission of children to classes higher than LKG will be subject to availability of vacancy.',
                ],
            ],
            [
                'title' => 'DOCUMENTS REQUIRED AT THE TIME OF ADMISSION',
                'text' => [],
                'list_style' => 'letters',
                'points' => [
                    'Original Birth Certificate',
                    'Two coloured passport size photographs.',
                    'School Leaving Certificate and Report Card (in case child is coming from other School).',
                    'Adhaar Card (Photo copy)',
                    'E- Punjab Certificate',
                ],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | App Assistance page (/app-assistance)
    |----------------------------------------------------------------------
    */
    'app_assistance_page' => [
        'title' => 'App Assistance',
        'meta_description' => 'How parents of Max Arthur Macauliffe Public School log in to the SchoolDeeds parent app.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'app_assistance_guide' => [
        'title' => 'SCHOOLDEEDS ON PARENT APP',
        'subtitle' => 'How to LOG IN SCHOOLDEEDS PARENT APP?',
        'steps' => [
            'Go to the Google Play Store or Apple App Store and search for “SchoolDeeds”.',
            'Install and open the [Mobile App](#).',
            'Enter your Registered Mobile No. and Click on Submit Button.',
            'You should receive an OTP on your registered mobile number via SMS.',
            'Once you receive the OTP enter it in the provided field and Click on Submit Button. So now you can Access the App.',
        ],
        'notes' => [
            '**Note :** This process is a one-time procedure.',
            'Once logged in, you are welcomed with various Features & information relating to Attendance, Homework, Gallery, News Board, Circulars, Datesheet, Fee details etc that are self Explanatory. Wish you to go through every links that are provided and explore more.',
            '**NOTE* :** Kindly update your [Mobile Apps](#) time to time to avoid difficulties during usage.',
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Alumni page (/alumni)
    |----------------------------------------------------------------------
    */
    'alumni_page' => [
        'title' => 'Alumni',
        'meta_description' => 'Former students of Max Arthur Macauliffe Public School and where they are now.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
    ],

    'alumni_list' => [
        // Sample photos from the design; replace them in the admin.
        'people' => [
            ['photo' => 'images/site/birthday-manveer-singh.png', 'name' => 'Mehranjit Singh', 'text' => 'Final year MBBS, AIIMS Bathinda'],
            ['photo' => 'images/site/birthday-arshdeep-singh.png', 'name' => 'Sajfot Kaur', 'text' => 'Final year MBBS, AIIMS Bathinda'],
            ['photo' => 'images/site/birthday-harpreet-singh.png', 'name' => 'Ritesh Singh', 'text' => 'Final year B.Tech, NIT Jalandhar'],
            ['photo' => 'images/site/birthday-arshdeep-singh.png', 'name' => 'Navkiran Kaur', 'text' => 'MBBS, PIMS Jalandhar'],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Contact Us page (/contact)
    |----------------------------------------------------------------------
    | Email and address come from the site-wide "contact" details.
    */
    'contact_page' => [
        'title' => 'Contact Us',
        'meta_description' => 'Contact Max Arthur Macauliffe Public School, Samrala: phone, email, address and an enquiry form.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
        'kicker' => 'Get in Touch',
        'heading' => 'Don’t Hesitate To Contact Us',
        'button' => 'Send us',
        'success' => 'Thank you. Your message has been sent, and a confirmation is on its way to your email.',
        'phone_display' => '+918283822326',
        'phone_href' => 'tel:+918283822326',
        'map_url' => 'https://www.google.com/maps/search/?api=1&query=Max+Arthur+Macauliffe+Public+School+Samrala',
        // Automatic reply emailed to the visitor (after "Dear {first name},").
        'reply_text' => [
            'Thank you for contacting Max Arthur Macauliffe Public School. This email confirms that your message has reached our school office.',
            'A member of our team will read it carefully and reply to this email address as soon as possible, usually within two working days. For admission enquiries, our office will also share the next steps for registration.',
        ],
        'reply_signoff' => 'The School Office',
    ],

    /*
    |----------------------------------------------------------------------
    | Resume page (/resume)
    |----------------------------------------------------------------------
    */
    'resume_page' => [
        'title' => 'Resume',
        'meta_description' => 'Submit your resume to Max Arthur Macauliffe Public School, Samrala.',
        'image' => 'images/site/about-hero.jpg',
        'image_alt' => 'Students at Max Arthur Macauliffe Public School',
        'heading' => 'Add Resume',
        'text' => 'Fill in your details and upload your resume.',
        'subjects' => ['English', 'Punjabi', 'Hindi', 'Mathematics', 'Science', 'Social Studies', 'Computer Science', 'Physical Education', 'Other'],
        'button' => 'Submit',
        'success' => 'Thank you. Your resume has been sent, and a confirmation is on its way to your email.',
        // Automatic reply emailed to the applicant (after "Dear {first name},").
        'reply_text' => [
            'Thank you for your interest in working with Max Arthur Macauliffe Public School. This email confirms that your resume has reached our school office.',
            'Our team will review your application and contact you by phone or email if your profile matches a current opening.',
        ],
        'reply_signoff' => 'The School Office',
    ],

    'footer' => [
        'columns' => [
            [
                'title' => 'Our Syllabus',
                'links' => [
                    ['label' => 'Our Syllabus', 'url' => '/school-objectives#syllabus'],
                    ['label' => 'Fee Structure 2025-26', 'url' => '#'],
                    ['label' => 'Book List 2025-26', 'url' => '#'],
                    ['label' => 'Admission Rules', 'url' => '/admission-rules'],
                    ['label' => 'App Assistance', 'url' => '/app-assistance'],
                ],
            ],
            [
                'title' => 'Explore More',
                'links' => [
                    ['label' => 'Our Trust', 'url' => '#'],
                    ['label' => 'History of School', 'url' => '/about'],
                    ['label' => 'Why Choose us', 'url' => '/about'],
                    ['label' => 'School profile', 'url' => '/about'],
                ],
            ],
        ],
        'contacts_title' => 'Our Contacts',
        'newsletter' => [
            'title' => 'Subscribe newsletter',
            'text' => 'Stay updated with the latest news, school announcements, and important updates.',
            'placeholder' => 'Enter your Email',
            'button' => 'Subscribe',
        ],
        'copyright' => '© 2026 Max Arthur Macauliffe Public School',
        'region' => 'Samrala · Ludhiana · Punjab',
    ],

    // Optional address that receives a queued email for each new subscriber.
    'newsletter_notify_email' => env('NEWSLETTER_NOTIFY_EMAIL'),

    // School office address that receives each Contact Us message and resume (Reply-To
    // is set to the visitor, so "Reply" in the mail app answers them directly).
    'contact_admin_email' => env('CONTACT_ADMIN_EMAIL'),

    // Times shown to visitors (e.g. in the Contact Us receipt). Data stays in UTC.
    'display_timezone' => env('SITE_DISPLAY_TIMEZONE', 'Asia/Kolkata'),

];
