<?php
/*
 * EDITABLE CONTENT DEFINITIONS
 *
 * Everything the admin panel can edit is described here, so the admin forms, the first-time
 * database seed and the public pages all agree.
 *
 * - fh_site_settings(): single values (text, toggles, images), grouped into admin pages.
 *   Stored in the `settings` table; the 'default' is used until something is saved.
 * - fh_content_types(): lists of items (portfolio, FAQ, services, ...), stored in the
 *   `content_items` table. 'seed' is the starting content inserted on first setup.
 *
 * Field types: text, textarea, url, email, tel, icon (Bootstrap Icons name, e.g. bi-stars),
 * tags (comma separated), image (upload), checkbox.
 */

function fh_site_settings(): array
{
    return [
        'contact' => [
            'label' => 'Contact & social',
            'intro' => 'Shown in the contact section, footer and anywhere else contact details appear.',
            'fields' => [
                'contact_email' => ['label' => 'Main email', 'type' => 'email', 'default' => 'info@fabhub.com'],
                'contact_email_2' => ['label' => 'Second email (optional)', 'type' => 'email', 'default' => 'contact@fabhub.com'],
                'contact_phone' => ['label' => 'Main phone', 'type' => 'tel', 'default' => '+234 904 300 6201'],
                'contact_phone_2' => ['label' => 'Second phone (optional)', 'type' => 'tel', 'default' => '+234 812 511 6911'],
                'contact_address' => ['label' => 'Office address', 'type' => 'text', 'default' => 'Jakande Estate, Oshodi-Isolo, Lagos 100102'],
                'contact_hours' => ['label' => 'Office hours', 'type' => 'text', 'default' => 'Monday – Friday, 9:00 AM – 5:00 PM'],
                'social_x' => ['label' => 'X (Twitter) URL', 'type' => 'url', 'default' => '', 'help' => 'Leave empty to hide the icon.'],
                'social_facebook' => ['label' => 'Facebook URL', 'type' => 'url', 'default' => ''],
                'social_instagram' => ['label' => 'Instagram URL', 'type' => 'url', 'default' => ''],
                'social_linkedin' => ['label' => 'LinkedIn URL', 'type' => 'url', 'default' => ''],
            ],
        ],
        'home' => [
            'label' => 'Home page',
            'intro' => 'Headline and call-to-action text on the home page.',
            'fields' => [
                'hero_pill' => ['label' => 'Small label above the headline', 'type' => 'text', 'default' => 'AI · Cloud · MLOps · Web'],
                'hero_title' => ['label' => 'Headline (highlighted part)', 'type' => 'text', 'default' => 'AI-driven solutions'],
                'hero_subtitle' => ['label' => 'Headline (rest)', 'type' => 'text', 'default' => 'for growing your business'],
                'hero_text' => ['label' => 'Intro paragraph', 'type' => 'textarea', 'default' => 'We design, build and run intelligent software — from LLM-powered products and automation to cloud infrastructure — so your team can move faster with less risk.'],
                'about_heading' => ['label' => '"Who we are" heading', 'type' => 'text', 'default' => 'A technology partner that ships, not just advises.'],
                'about_text' => ['label' => '"Who we are" paragraph', 'type' => 'textarea', 'default' => 'Modern IT needs more than technical execution. It needs strategic alignment, security, and architecture that scales. We combine enterprise software engineering, systems integration, automation and AI to deliver measurable results for complex businesses.'],
                'cta_title' => ['label' => 'Closing call-to-action heading', 'type' => 'text', 'default' => 'Have an AI project in mind?'],
                'cta_text' => ['label' => 'Closing call-to-action text', 'type' => 'textarea', 'default' => "Tell us what you're building. We'll get back to you with ideas and a plan."],
            ],
        ],
        'about' => [
            'label' => 'About page',
            'intro' => 'Text on the About page. Principles are managed under Content › Principles.',
            'fields' => [
                'about_hero_title' => ['label' => 'Headline (start)', 'type' => 'text', 'default' => 'We build'],
                'about_hero_accent' => ['label' => 'Headline (highlighted part)', 'type' => 'text', 'default' => 'digital foundations.'],
                'about_hero_text' => ['label' => 'Intro paragraph', 'type' => 'textarea', 'default' => 'Enterprise technology that strengthens resilience, accelerates digital transformation and creates lasting competitive advantage.'],
                'about_story_heading' => ['label' => 'Story heading', 'type' => 'text', 'default' => 'Technology treated as core infrastructure, not a side function.'],
                'about_story' => ['label' => 'Story', 'type' => 'textarea', 'rows' => 12, 'help' => 'Leave a blank line between paragraphs. The first paragraph is shown larger.', 'default' => "Professional IT today needs more than technical execution. It needs strategic alignment, governance discipline, cybersecurity vigilance and architecture that scales.\n\nOur expertise spans enterprise software engineering, digital platforms, systems integration, automation and AI-driven solutions. Every engagement is run with precision, accountability and measurable performance benchmarks.\n\nWe don't just build websites or apps. We design and engineer secure, scalable digital ecosystems that drive growth, improve how people engage with your business, and deliver results you can measure.\n\nWith a multinational outlook, we apply globally recognised standards for reliability, compliance and risk management, so our clients can compete confidently in fast-moving and regulated markets."],
            ],
        ],
        'sections' => [
            'label' => 'Sections',
            'intro' => 'Show or hide whole sections of the home page.',
            'fields' => [
                'show_stack' => ['label' => 'Technologies strip', 'type' => 'checkbox', 'default' => '1'],
                'show_about' => ['label' => 'Who we are', 'type' => 'checkbox', 'default' => '1'],
                'show_stats' => ['label' => 'Numbers strip', 'type' => 'checkbox', 'default' => '1'],
                'show_services' => ['label' => 'Services', 'type' => 'checkbox', 'default' => '1'],
                'show_process' => ['label' => 'How we work', 'type' => 'checkbox', 'default' => '1'],
                'show_portfolio' => ['label' => 'Portfolio', 'type' => 'checkbox', 'default' => '1'],
                'show_why' => ['label' => 'Why us', 'type' => 'checkbox', 'default' => '1'],
                'show_faq' => ['label' => 'FAQ', 'type' => 'checkbox', 'default' => '1'],
                'show_cta' => ['label' => 'Closing call to action', 'type' => 'checkbox', 'default' => '1'],
                'show_contact' => ['label' => 'Contact', 'type' => 'checkbox', 'default' => '1'],
            ],
        ],
        'seo' => [
            'label' => 'Search & sharing',
            'intro' => 'How pages appear in Google results and when links are shared on WhatsApp, LinkedIn, X, etc.',
            'fields' => [
                'seo_home_title' => ['label' => 'Home page title', 'type' => 'text', 'default' => 'AI, Cloud & Software Engineering', 'help' => 'The site name is added automatically.'],
                'seo_about_title' => ['label' => 'About page title', 'type' => 'text', 'default' => 'About Us'],
                'seo_description' => ['label' => 'Description', 'type' => 'textarea', 'default' => 'AI, machine learning, cloud and web solutions for growing businesses.', 'help' => 'About 150 characters works best.'],
                'seo_share_image' => ['label' => 'Share image', 'type' => 'image', 'default' => 'logo/fabhub-logo-1.png', 'help' => 'Ideally 1200 × 630 pixels.'],
            ],
        ],
    ];
}

function fh_content_types(): array
{
    return [
        'portfolio' => [
            'label' => 'Portfolio',
            'single' => 'project',
            'title' => 'name',
            'fields' => [
                'name' => ['label' => 'Project name', 'type' => 'text', 'required' => true],
                'type' => ['label' => 'Type', 'type' => 'text', 'help' => 'e.g. E-commerce, Web3 marketplace'],
                'image' => ['label' => 'Screenshot', 'type' => 'image', 'required' => true],
                'summary' => ['label' => 'Summary', 'type' => 'textarea', 'required' => true],
                'tags' => ['label' => 'Tags', 'type' => 'tags', 'help' => 'Separate with commas'],
                'link' => ['label' => 'Live site link (optional)', 'type' => 'url'],
            ],
            'seed' => [
                ['name' => 'Metalink', 'type' => 'Web3 marketplace', 'image' => 'portfolio/web-1.webp', 'summary' => 'A marketplace for buying and selling NFTs with Ethereum. Users explore collections, compare prices and purchase digital collectibles directly.', 'tags' => ['Marketplace', 'Ethereum', 'Web app'], 'link' => ''],
                ['name' => 'FindGigs', 'type' => 'Talent platform', 'image' => 'portfolio/web-2.webp', 'summary' => 'Connects freelancers with tech job opportunities. Search gigs by skill and location, post jobs and browse listings in one place.', 'tags' => ['Job board', 'Search', 'Web app'], 'link' => ''],
                ['name' => 'FBM Stream', 'type' => 'Music streaming', 'image' => 'portfolio/web-3.webp', 'summary' => 'A streaming and production platform where artists upload tracks, manage profiles and engage fans through playlists, events and rewards.', 'tags' => ['Streaming', 'Creator tools', 'Payments'], 'link' => ''],
                ['name' => 'Market-Hub', 'type' => 'E-commerce', 'image' => 'portfolio/web-5.webp', 'summary' => 'An online store that lets customers shop a wide range of products with a fast, simple checkout experience.', 'tags' => ['E-commerce', 'Checkout', 'Web app'], 'link' => ''],
            ],
        ],
        'faq' => [
            'label' => 'FAQ',
            'single' => 'question',
            'title' => 'question',
            'fields' => [
                'question' => ['label' => 'Question', 'type' => 'text', 'required' => true],
                'answer' => ['label' => 'Answer', 'type' => 'textarea', 'required' => true],
            ],
            'seed' => [
                ['question' => 'What services do you offer?', 'answer' => 'AI and machine learning, large language model (LLM) solutions, AI automation and RAG systems, cloud infrastructure and migration, MLOps, and web development and design. You can use one service or have us cover the whole stack.'],
                ['question' => 'How do I request a quote?', 'answer' => 'Click "Get a Quote" anywhere on the site and tell us about your project. We review every request and come back with questions and a tailored proposal.'],
                ['question' => 'Can you tailor a solution to my business?', 'answer' => 'Yes. Every engagement starts with a discovery phase to understand your goals, users and data, so what we build fits your business rather than a template.'],
                ['question' => 'Do you support projects after launch?', 'answer' => 'Yes. We monitor and optimise what we build, and offer ongoing support and improvements as your needs change.'],
                ['question' => 'How can I reach your team?', 'answer' => 'Use the contact form below, email info@fabhub.com, or call +234 904 300 6201. Our office hours are Monday to Friday, 9:00 AM to 5:00 PM.'],
            ],
        ],
        'service' => [
            'label' => 'Services',
            'single' => 'service',
            'title' => 'title',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'required' => true],
                'tags' => ['label' => 'Tags', 'type' => 'tags', 'help' => 'Separate with commas'],
                'featured' => ['label' => 'Featured (large dark card)', 'type' => 'checkbox'],
            ],
            'seed' => [
                ['title' => 'AI & Machine Learning', 'icon' => 'bi-stars', 'description' => 'Custom models that turn your data into predictions, recommendations and decisions, built for your domain rather than off-the-shelf.', 'tags' => ['AI-powered solutions', 'Machine learning', 'Deep learning models'], 'featured' => '1'],
                ['title' => 'Large Language Models', 'icon' => 'bi-chat-square-dots', 'description' => 'Assistants and copilots that understand your business.', 'tags' => ['LLM API integration', 'Custom LLM solutions', 'Fine-tuning'], 'featured' => ''],
                ['title' => 'AI Automation', 'icon' => 'bi-robot', 'description' => 'Remove repetitive work and connect your systems intelligently.', 'tags' => ['Process automation', 'Intelligent automation', 'RAG systems'], 'featured' => ''],
                ['title' => 'Cloud Solutions', 'icon' => 'bi-cloud', 'description' => 'Secure, scalable infrastructure that grows with you.', 'tags' => ['Infrastructure', 'Migration', 'Cloud security'], 'featured' => ''],
                ['title' => 'MLOps', 'icon' => 'bi-activity', 'description' => 'Ship models with confidence and keep them performing.', 'tags' => ['Deployment', 'Monitoring', 'Governance'], 'featured' => ''],
                ['title' => 'Web Development & Design', 'icon' => 'bi-window-stack', 'description' => 'Fast, responsive websites and platforms your customers enjoy using.', 'tags' => ['Custom websites', 'Responsive design', 'CMS'], 'featured' => ''],
            ],
        ],
        'stat' => [
            'label' => 'Numbers strip',
            'single' => 'number',
            'title' => 'value',
            'fields' => [
                'value' => ['label' => 'Value', 'type' => 'text', 'required' => true, 'help' => 'Short, e.g. 24/7, 4+, Lagos'],
                'label' => ['label' => 'Label', 'type' => 'text', 'required' => true],
            ],
            'seed' => [
                ['value' => '6', 'label' => 'Service lines, one team'],
                ['value' => '4+', 'label' => 'Platforms launched'],
                ['value' => '24/7', 'label' => 'Support & monitoring'],
                ['value' => 'Lagos', 'label' => 'HQ · working remotely worldwide'],
            ],
        ],
        'tech' => [
            'label' => 'Technologies',
            'single' => 'technology',
            'title' => 'name',
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                'icon' => ['label' => 'Icon', 'type' => 'icon'],
            ],
            'seed' => [
                ['name' => 'Python', 'icon' => 'bi-filetype-py'], ['name' => 'PyTorch', 'icon' => 'bi-fire'],
                ['name' => 'OpenAI', 'icon' => 'bi-stars'], ['name' => 'LangChain', 'icon' => 'bi-link-45deg'],
                ['name' => 'AWS', 'icon' => 'bi-amazon'], ['name' => 'Google Cloud', 'icon' => 'bi-google'],
                ['name' => 'Azure', 'icon' => 'bi-microsoft'], ['name' => 'Docker', 'icon' => 'bi-box-seam'],
                ['name' => 'Kubernetes', 'icon' => 'bi-diagram-3'], ['name' => 'PHP', 'icon' => 'bi-filetype-php'],
                ['name' => 'React', 'icon' => 'bi-filetype-jsx'], ['name' => 'MySQL', 'icon' => 'bi-database'],
                ['name' => 'GitHub', 'icon' => 'bi-github'],
            ],
        ],
        'step' => [
            'label' => 'How we work',
            'single' => 'step',
            'title' => 'title',
            'fields' => [
                'title' => ['label' => 'Step title', 'type' => 'text', 'required' => true],
                'text' => ['label' => 'Description', 'type' => 'textarea', 'required' => true],
            ],
            'seed' => [
                ['title' => 'Discover', 'text' => 'We dig into your goals, users and data to define the problem worth solving and how success is measured.'],
                ['title' => 'Strategise', 'text' => 'A tailored roadmap and architecture, with priorities, milestones and the right technology choices.'],
                ['title' => 'Build & deploy', 'text' => 'Short, iterative cycles with working software at every step, shipped to secure cloud infrastructure.'],
                ['title' => 'Monitor & optimise', 'text' => 'We keep watching performance, cost and accuracy, and keep improving as your needs evolve.'],
            ],
        ],
        'why' => [
            'label' => 'Why us',
            'single' => 'reason',
            'title' => 'title',
            'fields' => [
                'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true],
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'text' => ['label' => 'Description', 'type' => 'textarea', 'required' => true],
            ],
            'seed' => [
                ['icon' => 'bi-award', 'title' => 'Industry expertise', 'text' => 'Deep domain knowledge to navigate complex challenges and spot opportunities.'],
                ['icon' => 'bi-bar-chart-line', 'title' => 'Data-driven', 'text' => 'Decisions backed by analytics, with results you can measure.'],
                ['icon' => 'bi-clock-history', 'title' => 'On-time delivery', 'text' => 'Committed timelines, delivered without cutting corners on quality.'],
                ['icon' => 'bi-patch-check', 'title' => 'Results-focused', 'text' => 'Tangible outcomes that drive growth and a clear return on investment.'],
            ],
        ],
        'principle' => [
            'label' => 'Principles (About)',
            'single' => 'principle',
            'title' => 'title',
            'fields' => [
                'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true],
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'text' => ['label' => 'Description', 'type' => 'textarea', 'required' => true],
            ],
            'seed' => [
                ['icon' => 'bi-bullseye', 'title' => 'Business outcomes first', 'text' => 'Technology choices follow your goals, never the other way round.'],
                ['icon' => 'bi-shield-lock', 'title' => 'Secure by default', 'text' => 'Security, privacy and compliance designed in from the first sprint.'],
                ['icon' => 'bi-arrows-angle-expand', 'title' => 'Built to scale', 'text' => 'Architecture that grows with your users, data and ambitions.'],
                ['icon' => 'bi-people', 'title' => 'True partnership', 'text' => 'Transparent communication and long-term support after launch.'],
            ],
        ],
    ];
}
