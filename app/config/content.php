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
                'contact_whatsapp' => ['label' => 'WhatsApp number', 'type' => 'tel', 'default' => '', 'help' => 'With country code, e.g. +234 904 300 6201. Shows a "Chat on WhatsApp" button on the site. Leave empty to hide it.'],
                'whatsapp_message' => ['label' => 'WhatsApp greeting', 'type' => 'text', 'default' => "Hi FABHUB, I'd like to talk about a project.", 'help' => 'Pre-filled message when a visitor opens the chat.'],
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
                'services_heading' => ['label' => 'Services heading', 'type' => 'text', 'default' => 'Everything you need to build with AI'],
                'services_lead' => ['label' => 'Services intro', 'type' => 'textarea', 'rows' => 2, 'default' => 'From the first prototype to models running in production, one team covers the whole stack.'],
                'process_heading' => ['label' => '"How we work" heading', 'type' => 'text', 'default' => 'From idea to production in four steps'],
                'process_lead' => ['label' => '"How we work" intro', 'type' => 'textarea', 'rows' => 2, 'default' => "A clear, repeatable process that keeps you in control and gets value into users' hands early."],
                'portfolio_heading' => ['label' => 'Portfolio heading', 'type' => 'text', 'default' => "Products we've built"],
                'portfolio_lead' => ['label' => 'Portfolio intro', 'type' => 'textarea', 'rows' => 2, 'default' => 'Platforms designed, engineered and launched for clients across marketplaces, media and commerce.'],
                'why_heading' => ['label' => '"Why us" heading', 'type' => 'text', 'default' => "Built for businesses that can't afford to guess"],
                'testimonials_heading' => ['label' => 'Testimonials heading', 'type' => 'text', 'default' => 'What our clients say'],
                'faq_heading' => ['label' => 'FAQ heading', 'type' => 'text', 'default' => 'Questions, answered'],
                'faq_lead' => ['label' => 'FAQ intro', 'type' => 'text', 'default' => "Can't find what you're looking for? We're happy to help."],
                'cta_title' => ['label' => 'Closing call-to-action heading', 'type' => 'text', 'default' => 'Have an AI project in mind?'],
                'cta_text' => ['label' => 'Closing call-to-action text', 'type' => 'textarea', 'default' => "Tell us what you're building. We'll get back to you with ideas and a plan."],
                'quote_budgets' => ['label' => 'Quote form: budget options', 'type' => 'text', 'default' => 'Not sure yet, Under ₦2M, ₦2M – ₦10M, ₦10M – ₦30M, Above ₦30M', 'help' => 'Separate with commas. Shown in the "Get a Quote" form.'],
                'quote_timelines' => ['label' => 'Quote form: timeline options', 'type' => 'text', 'default' => 'As soon as possible, Within 1 month, 1 – 3 months, 3+ months, Flexible', 'help' => 'Separate with commas.'],
                'footer_tagline' => ['label' => 'Footer tagline', 'type' => 'text', 'default' => 'AI, cloud and software engineering for businesses that want to grow with confidence.'],
            ],
        ],
        'about' => [
            'label' => 'About page',
            'intro' => 'Text on the About page. Principles are managed under Content › Principles.',
            'fields' => [
                'about_hero_title' => ['label' => 'Headline (start)', 'type' => 'text', 'default' => 'We build'],
                'team_heading' => ['label' => 'Team heading', 'type' => 'text', 'default' => 'The people behind the work', 'help' => 'The team section appears once you add people under Content › Team.'],
                'team_lead' => ['label' => 'Team intro', 'type' => 'text', 'default' => 'Engineers, designers and strategists who care about shipping things that last.'],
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
                'show_testimonials' => ['label' => 'Testimonials (only shown once you add one)', 'type' => 'checkbox', 'default' => '1'],
                'show_why' => ['label' => 'Why us', 'type' => 'checkbox', 'default' => '1'],
                'show_faq' => ['label' => 'FAQ', 'type' => 'checkbox', 'default' => '1'],
                'show_blog' => ['label' => 'Latest blog posts (only shown once a post is published)', 'type' => 'checkbox', 'default' => '1'],
                'show_cta' => ['label' => 'Closing call to action', 'type' => 'checkbox', 'default' => '1'],
                'show_contact' => ['label' => 'Contact', 'type' => 'checkbox', 'default' => '1'],
            ],
        ],
        'notifications' => [
            'label' => 'Notifications',
            'intro' => 'How you hear about new enquiries and messages, and the account used to send email from the dashboard.',
            // Sub-headings shown above these fields
            'sections' => ['mail_host' => 'Email account (SMTP)', 'notify_email' => 'Who gets notified', 'telegram_token' => 'Telegram'],
            'fields' => [
                'mail_host' => ['label' => 'SMTP server', 'type' => 'text', 'default' => '', 'help' => 'e.g. mail.yourdomain.com, smtp.zoho.com, smtp-relay.brevo.com or smtp.gmail.com. Leave empty to turn email off.'],
                'mail_port' => ['label' => 'Port', 'type' => 'number', 'default' => '587', 'min' => 1, 'max' => 65535, 'help' => 'Usually 587 (TLS) or 465 (SSL).'],
                'mail_encryption' => ['label' => 'Encryption', 'type' => 'select', 'default' => 'tls', 'options' => ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None (not recommended)']],
                'mail_username' => ['label' => 'SMTP username', 'type' => 'text', 'default' => '', 'help' => 'Usually your full email address.'],
                'mail_password' => ['label' => 'SMTP password', 'type' => 'secret', 'default' => '', 'help' => 'Stored encrypted. For Gmail use an app password, not your normal password.'],
                'mail_from' => ['label' => 'Send from address', 'type' => 'email', 'default' => '', 'help' => 'Often must be the same as the username. Empty = use the username.'],
                'mail_from_name' => ['label' => 'Send from name', 'type' => 'text', 'default' => 'FABHUB Website'],
                'notify_email' => ['label' => 'Send new leads to', 'type' => 'emails', 'default' => '', 'help' => 'One or more addresses, separated by commas.'],
                'mail_send_receipt' => ['label' => 'Email visitors a "we received your message" receipt', 'type' => 'checkbox', 'default' => '1'],
                'telegram_token' => ['label' => 'Telegram bot token', 'type' => 'secret', 'default' => '', 'pattern' => '/^\d{5,}:[A-Za-z0-9_-]{20,}$/', 'pattern_error' => "That doesn't look like a bot token (it looks like 123456789:ABC…).", 'help' => 'From @BotFather. Stored encrypted. Leave empty to turn Telegram off.'],
                'telegram_chat_id' => ['label' => 'Telegram chat ID', 'type' => 'text', 'default' => '', 'pattern' => '/^-?\d{3,20}$/', 'pattern_error' => 'A chat ID is a number (group IDs start with -).'],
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
                'analytics_plausible' => ['label' => 'Plausible Analytics: site domain (optional)', 'type' => 'text', 'max' => 100,
                    'pattern' => '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', 'pattern_error' => 'Enter just the domain, e.g. fabhub.com',
                    'help' => 'Visitor stats without cookies or a consent banner. Create the site at plausible.io, then enter the same domain here.'],
                'analytics_ga4' => ['label' => 'Google Analytics 4: measurement ID (optional)', 'type' => 'text', 'max' => 20,
                    'pattern' => '/^G-[A-Z0-9]{4,15}$/', 'pattern_error' => 'A measurement ID looks like G-ABC123XYZ9.',
                    'help' => 'Found in Google Analytics under Admin > Data streams. Google Analytics uses cookies.'],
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
                'client' => ['label' => 'Client (optional)', 'type' => 'text', 'help' => 'Case study page details below are all optional; empty parts are simply not shown.'],
                'year' => ['label' => 'Year (optional)', 'type' => 'text'],
                'challenge' => ['label' => 'Case study: the challenge', 'type' => 'textarea', 'help' => 'What problem did the client have?'],
                'solution' => ['label' => 'Case study: what we built', 'type' => 'textarea'],
                'results' => ['label' => 'Case study: results', 'type' => 'textarea', 'help' => 'Outcomes, numbers, feedback. Blank lines start new paragraphs.'],
                'image_2' => ['label' => 'Extra screenshot (optional)', 'type' => 'image'],
                'image_3' => ['label' => 'Extra screenshot (optional)', 'type' => 'image'],
            ],
            'seed' => [
                ['name' => 'Metalink', 'type' => 'Web3 marketplace', 'image' => 'portfolio/web-1.webp', 'summary' => 'A marketplace for buying and selling NFTs with Ethereum. Users explore collections, compare prices and purchase digital collectibles directly.', 'tags' => ['Marketplace', 'Ethereum', 'Web app'], 'link' => ''],
                ['name' => 'FindGigs', 'type' => 'Talent platform', 'image' => 'portfolio/web-2.webp', 'summary' => 'Connects freelancers with tech job opportunities. Search gigs by skill and location, post jobs and browse listings in one place.', 'tags' => ['Job board', 'Search', 'Web app'], 'link' => ''],
                ['name' => 'FBM Stream', 'type' => 'Music streaming', 'image' => 'portfolio/web-3.webp', 'summary' => 'A streaming and production platform where artists upload tracks, manage profiles and engage fans through playlists, events and rewards.', 'tags' => ['Streaming', 'Creator tools', 'Payments'], 'link' => ''],
                ['name' => 'Market-Hub', 'type' => 'E-commerce', 'image' => 'portfolio/web-5.webp', 'summary' => 'An online store that lets customers shop a wide range of products with a fast, simple checkout experience.', 'tags' => ['E-commerce', 'Checkout', 'Web app'], 'link' => ''],
            ],
        ],
        'post' => [
            'label' => 'Blog posts',
            'single' => 'post',
            'title' => 'title',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'date' => ['label' => 'Publish date', 'type' => 'date', 'help' => 'Posts dated in the future stay hidden until that day. Empty = today.'],
                'cover' => ['label' => 'Cover image', 'type' => 'image', 'help' => 'Wide images work best, e.g. 1600 × 900.'],
                'excerpt' => ['label' => 'Summary', 'type' => 'textarea', 'rows' => 3, 'max' => 400, 'required' => true, 'help' => 'One or two sentences, shown in the blog list and in search results.'],
                'body' => ['label' => 'Article', 'type' => 'textarea', 'rows' => 18, 'max' => 50000, 'required' => true,
                    'help' => 'Leave a blank line between paragraphs. Start a line with ## for a heading, ### for a smaller heading, - for a bullet. Use **bold** and [link text](https://example.com).'],
                'author' => ['label' => 'Author (optional)', 'type' => 'text'],
                'tags' => ['label' => 'Tags', 'type' => 'tags', 'help' => 'Separate with commas'],
            ],
            'seed' => [],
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
        'about_point' => [
            'label' => '"Who we are" points',
            'single' => 'point',
            'title' => 'title',
            'fields' => [
                'icon' => ['label' => 'Icon', 'type' => 'icon', 'required' => true],
                'title' => ['label' => 'Title', 'type' => 'text', 'required' => true],
                'text' => ['label' => 'Description', 'type' => 'text', 'required' => true],
            ],
            'seed' => [
                ['icon' => 'bi-diagram-3', 'title' => 'Strategy first', 'text' => 'Every engagement starts with your business goals and a clear roadmap.'],
                ['icon' => 'bi-shield-lock', 'title' => 'Security and governance', 'text' => 'Risk, compliance and data protection built in from day one.'],
                ['icon' => 'bi-graph-up-arrow', 'title' => 'Measurable outcomes', 'text' => "Clear benchmarks and reporting, so you always know what you're getting."],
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
        'testimonial' => [
            'label' => 'Testimonials',
            'single' => 'testimonial',
            'title' => 'name',
            'fields' => [
                'quote' => ['label' => 'What they said', 'type' => 'textarea', 'required' => true, 'max' => 600, 'help' => 'Keep it short: two or three sentences read best.'],
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                'role' => ['label' => 'Role and company', 'type' => 'text', 'help' => 'e.g. CTO, Acme Logistics'],
                'photo' => ['label' => 'Photo (optional)', 'type' => 'image', 'help' => 'A square headshot works best. Without one, their initials are shown.'],
                'link' => ['label' => 'Company or LinkedIn link (optional)', 'type' => 'url'],
            ],
            'seed' => [],
        ],
        'team' => [
            'label' => 'Team',
            'single' => 'person',
            'title' => 'name',
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                'role' => ['label' => 'Role', 'type' => 'text', 'required' => true, 'help' => 'e.g. Lead ML Engineer'],
                'photo' => ['label' => 'Photo', 'type' => 'image', 'help' => 'A square photo, at least 600 × 600 pixels. Without one, their initials are shown.'],
                'bio' => ['label' => 'Short bio (optional)', 'type' => 'textarea', 'max' => 400],
                'linkedin' => ['label' => 'LinkedIn URL (optional)', 'type' => 'url'],
                'x' => ['label' => 'X (Twitter) URL (optional)', 'type' => 'url'],
            ],
            'seed' => [],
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
