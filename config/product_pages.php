<?php

/*
 * Words for each product's page on the public site (/products/{key}).
 * Keyed by the product's `key`. A product without an entry here gets a short page
 * built from its name, tagline and description in Admin -> Products.
 * Describe only what the product really does today.
 *
 * Optional keys: `signup_url` / `signup_whatsapp` change where "Get started" goes (see
 * RegisteredUserController::createForProduct), `get_started_label` renames that button, and
 * `explainer` adds a short "what it is / what it is not" block. Packages and prices live in
 * config/product_pricing.php.
 */

return [

    'pms' => [
        'title' => 'Anysio PMS · Property and room rental management',
        'description' => 'Anysio PMS runs property and room rentals in one place: properties, units and rooms, tenants and owners, leases, invoices and payments, water billing, maintenance, move-outs and portals for tenants and owners.',
        'headline' => 'Run every room, lease and bill from one place.',
        'lead' => 'Anysio PMS replaces the spreadsheets, chat groups and paper receipts behind room and property rentals. Set up your properties once, and the system keeps leases, invoices, water bills, repairs and move-outs in order.',
        'audience' => ['Room-rental operators', 'Property agents', 'Property owners', 'Their tenants'],
        // Self-service demo: people register on the demo site themselves. Products without this
        // entry book a demo by WhatsApp.
        'demo' => [
            'register_url' => env('PMS_DEMO_REGISTER_URL', 'https://test-pms.anysio.com/register'),
            'ref_code' => env('PMS_DEMO_REF_CODE', 'FORDE-MXQ4'),
            'question' => 'How do you manage your rentals?',
            // Each choice adds these to the demo site's register link, so it is picked there.
            'roles' => [
                'owner' => ['label' => 'Owner', 'text' => 'I manage my own properties or rentals.', 'query' => ['role' => 'owner', 'has_agent' => 'no']],
                'agent' => ['label' => 'Agent', 'text' => 'I help multiple owners manage their properties or rentals.', 'query' => ['role' => 'agent']],
            ],
        ],
        'features_title' => 'Everything a rental business runs on',
        'features' => [
            [
                'icon' => 'building',
                'title' => 'Properties, units and rooms',
                'text' => 'Your whole portfolio in one tidy structure, from a whole house down to a single room.',
                'points' => [
                    'Property → unit → room, with owner, address and road (Jalan) number',
                    'See which rooms are vacant, occupied or under repair',
                    'Track furniture and assets in each room, with their condition',
                    'Edit many records at once in a spreadsheet-style grid',
                ],
            ],
            [
                'icon' => 'users',
                'title' => 'Tenants and owners',
                'text' => 'Every person you deal with, with the documents and details you need.',
                'points' => [
                    'Individual and company tenants, with IC or passport and documents',
                    'Emergency contacts and company details for each tenant',
                    'Owner records with company, SSM and bank details',
                    'Bank account numbers are stored encrypted and shown only as the last four digits',
                ],
            ],
            [
                'icon' => 'document',
                'title' => 'Leases',
                'text' => 'Rent out a whole property, one unit or one room, on the terms you agree.',
                'points' => [
                    'Monthly rent, one-time fees and deposits on each lease',
                    'Renewals keep the full history of every term',
                    'Upload the stamping certificate to the lease',
                    'The dashboard warns you about leases ending soon',
                ],
            ],
            [
                'icon' => 'receipt',
                'title' => 'Invoices and payments',
                'text' => 'Bills go out on time, and you always know who still owes what.',
                'points' => [
                    'First and monthly invoices are created for you',
                    'Add one-off bills, and print invoices, receipts and statements',
                    'Tenants upload proof of payment; you record and receipt each payment',
                    'Late penalties with grace days and caps, and a credit wallet for overpayments',
                ],
            ],
            [
                'icon' => 'drop',
                'title' => 'Water and utilities',
                'text' => 'Meter readings in, fair water bills out, even for shared meters.',
                'points' => [
                    'A meter for each property, unit or room, with opening readings',
                    'Monthly readings with the full history and calculation',
                    'Tariffs with effective dates, so old bills keep their old rates',
                    'Split a shared main meter fairly between rooms',
                    'Smart Scan add-on: fill readings from a photo of the meter',
                ],
            ],
            [
                'icon' => 'wrench',
                'title' => 'Maintenance',
                'text' => 'From a tenant\'s complaint to a fixed job and the right bill.',
                'points' => [
                    'Jobs from tenant requests, or added by your team',
                    'Assign staff or contractors and keep photos as proof',
                    'On completion, choose who pays: tenant, owner or you, and invoice them',
                    'Take on jobs for places you don\'t manage, too',
                ],
            ],
            [
                'icon' => 'door',
                'title' => 'Move-outs and refunds',
                'text' => 'Close a tenancy cleanly, with every ringgit accounted for.',
                'points' => [
                    'Checkout uses the deposits actually collected',
                    'Deduct unpaid bills and damages, then refund the balance',
                    'Refunds are drafted, reviewed and approved before payout',
                    'Every adjustment is recorded, so the numbers can be checked later',
                ],
            ],
            [
                'icon' => 'portal',
                'title' => 'Portals for tenants and owners',
                'text' => 'Fewer calls and messages: people see their own information.',
                'points' => [
                    'Tenants see their leases and bills and upload payment proof',
                    'Service requests with chat, photos and read receipts',
                    'Owners get their own dashboard, properties and invoices',
                    'Smart Scan add-on: fill payments from tenants\' receipts',
                ],
            ],
            [
                'icon' => 'shield',
                'title' => 'Your team, in control',
                'text' => 'Grow the business without losing track of who did what.',
                'points' => [
                    'Staff accounts with roles that decide what each person can do',
                    'Your own templates for agreements, invoices and receipts',
                    'A fee catalogue with cost and selling prices',
                    'A change history, sign-in with passkeys, and install on your phone',
                ],
            ],
        ],
        'steps_title' => 'How a tenancy runs in Anysio PMS',
        'steps' => [
            ['label' => 'Set up', 'title' => 'Add your places', 'text' => 'Properties, units and rooms, with owners and meters.'],
            ['label' => 'Rent', 'title' => 'Sign a lease', 'text' => 'Add the tenant, the rent, the fees and the deposit.'],
            ['label' => 'Bill', 'title' => 'Bills go out', 'text' => 'Rent and water invoices each month, with penalties if late.'],
            ['label' => 'Care', 'title' => 'Look after it', 'text' => 'Record payments and handle repairs as they come in.'],
            ['label' => 'Close', 'title' => 'Move out', 'text' => 'Settle the deposit and refund what\'s left.'],
        ],
    ],

    'social' => [
        'title' => 'Anysio Social · Social media management',
        'description' => 'Anysio Social helps teams plan, approve, publish and track Facebook Page and Instagram posts: a content calendar, an approval workflow, direct publishing, a comments inbox and analytics.',
        'headline' => 'Plan, approve and publish your social media as a team.',
        'lead' => 'Anysio Social gives your team one place for Facebook and Instagram: plan posts on a calendar, get them approved, publish them on time, answer comments and see what works.',
        'audience' => ['Brands and businesses', 'Marketing teams', 'Agencies', 'Facebook Pages and Instagram accounts'],
        'features_title' => 'From idea to published post, and what happens next',
        'features' => [
            [
                'icon' => 'calendar',
                'title' => 'Content calendar',
                'text' => 'See every planned post for the month at a glance.',
                'points' => [
                    'Month view of every scheduled post',
                    'Filter by account or by status',
                    'Click a day to start a new post',
                    'The dashboard shows this week\'s posts and what\'s waiting',
                ],
            ],
            [
                'icon' => 'check',
                'title' => 'Approval workflow',
                'text' => 'Nothing goes out before the right person says yes.',
                'points' => [
                    'Draft → Pending approval → Approved → Published',
                    'Request changes to send a post back to its writer',
                    'Every step is logged, with comments',
                    'Editors write; managers and admins approve',
                ],
            ],
            [
                'icon' => 'send',
                'title' => 'Direct publishing',
                'text' => 'Approved posts go out to Facebook and Instagram by themselves.',
                'points' => [
                    'Publish automatically at the planned time, or press Publish Now',
                    'The link to each live post is saved',
                    'If an account fails, the post comes back with the reason',
                    'No account ever gets the same post twice',
                ],
            ],
            [
                'icon' => 'chat',
                'title' => 'Comments inbox',
                'text' => 'Every comment on your posts, in one list.',
                'points' => [
                    'Read comments from Facebook and Instagram together',
                    'Reply as your Page or Instagram account',
                    'Hide or delete comments',
                    'Needs Reply shows the ones nobody has answered',
                ],
            ],
            [
                'icon' => 'chart',
                'title' => 'Analytics',
                'text' => 'Know which posts work, with numbers straight from Meta.',
                'points' => [
                    'Views, reach, reactions, comments, shares, saves and clicks per post',
                    'Engagement rate per post and per account',
                    'Numbers update every hour; follower counts every night',
                    'A follower growth chart for each account',
                ],
            ],
            [
                'icon' => 'image',
                'title' => 'Media and caption templates',
                'text' => 'Write and design once, use again and again.',
                'points' => [
                    'Upload images and videos once and reuse them in posts',
                    'Tag and search your media library',
                    'Reusable captions and hashtag sets',
                    'Links turn into preview cards on Facebook',
                ],
            ],
            [
                'icon' => 'bell',
                'title' => 'Notifications',
                'text' => 'The right person hears about the right post.',
                'points' => [
                    'Posts waiting for your approval',
                    'Approvals and requested changes on your posts',
                    'Posts past their planned time that aren\'t out yet',
                ],
            ],
            [
                'icon' => 'users',
                'title' => 'Your own workspace',
                'text' => 'Your team, accounts and posts stay private to your company.',
                'points' => [
                    'Each company gets a workspace of its own',
                    'Invite your team; they sign in with their Anysio account',
                    'Roles: Editor, Manager and Admin',
                ],
            ],
        ],
        'steps_title' => 'How a post moves through Anysio Social',
        'steps' => [
            ['label' => 'Draft', 'title' => 'Write it', 'text' => 'Caption, media, accounts and the planned time.'],
            ['label' => 'Pending', 'title' => 'Send for approval', 'text' => 'A manager reviews it, or asks for changes.'],
            ['label' => 'Approved', 'title' => 'Ready to go', 'text' => 'It waits for its planned time.'],
            ['label' => 'Published', 'title' => 'Live', 'text' => 'Out on Facebook and Instagram, with the link saved.'],
            ['label' => 'Learn', 'title' => 'See the numbers', 'text' => 'Reach and engagement come back every hour.'],
        ],
    ],

    'web' => [
        'title' => 'Anysio Web · Build your own website with your own data',
        'description' => 'Anysio Web is a platform to build and manage your own business website or landing page: an information site that introduces your business, shared at its own public link. First month free, then a monthly plan.',
        'headline' => 'Build your own website with your own data.',
        'lead' => 'Anysio Web is a platform to build and manage your own business website or landing page. It is an information site that introduces your business: who you are, what you offer, your photos, opening hours, location and how to contact you. You build it and keep it up to date yourself, and your customers see it at its own public link.',
        'audience' => ['Small businesses', 'Shops and restaurants', 'Guest houses and homestays', 'Schools and professional firms'],
        // "Get started" (/register/web): an explicit sign-up link wins, then the product's own
        // address in Admin -> Products (its /register page). Until Anysio Web has either, starting
        // the free month opens a WhatsApp chat with the Anysio team.
        'signup_url' => env('ANYSIO_WEB_SIGNUP_URL'),
        // Once Anysio Web has its address, sign-up stays on the Hub's own form (one Anysio account,
        // password typed only here) and the new account is sent into Web's portal.
        'hub_signup' => true,
        'signup_whatsapp' => 'Hi Anysio, I would like to start my free month of Anysio Web.',
        'get_started_label' => 'Start your free month',
        // A plain answer to "what is it?", shown before the features.
        'explainer' => [
            'title' => 'What is Anysio Web?',
            'text' => 'A simple platform where you create one website or landing page to introduce your business. You choose a template, fill in your own information, and publish. Anysio hosts it for you.',
            'is' => [
                'A website or landing page that introduces your business',
                'Your story, services, prices, photos, opening hours and location',
                'Contact, WhatsApp and map buttons so customers can reach you',
                'Built, changed and managed by you, whenever you like',
            ],
            'is_not' => [
                'An online shop: no cart, checkout or online payments',
                'A booking or member system',
                'A place to upload your own code',
            ],
        ],
        'features_title' => 'Everything you need to introduce your business online',
        'features' => [
            [
                'icon' => 'grid',
                'title' => 'Build it yourself',
                'text' => 'Put your page together from ready-made sections. No code needed.',
                'points' => [
                    'One landing page, or a few pages such as Home, About, Services and Contact',
                    'Sections for a banner, about us, services, prices, gallery, hours and contact',
                    'Change your words, photos and details whenever you like',
                    'Preview your changes before you publish them',
                ],
            ],
            [
                'icon' => 'image',
                'title' => 'Modern, mobile-friendly templates',
                'text' => 'Start from a template made for businesses like yours.',
                'points' => [
                    'Templates for shops, food, stays, schools, firms and trades',
                    'Every template works on phones, tablets and computers',
                    'Choose your colours and logo to match your brand',
                ],
            ],
            [
                'icon' => 'document',
                'title' => 'Your own data',
                'text' => 'Your website\'s content belongs to you and stays in one place.',
                'points' => [
                    'Pages, sections and settings are saved in your Anysio account',
                    'Update your details once and every page shows them',
                    'No files to upload or servers to look after',
                ],
            ],
            [
                'icon' => 'send',
                'title' => 'Your own public link',
                'text' => 'Share one address with your customers.',
                'points' => [
                    'Your site gets its own public link to share anywhere',
                    'Visitors see only your published site, never your editor',
                    'Contact and WhatsApp buttons bring customers straight to you',
                ],
            ],
            [
                'icon' => 'shield',
                'title' => 'Hosted and looked after',
                'text' => 'We run the website for you, so you can run your business.',
                'points' => [
                    'Hosting and security updates are included in your plan',
                    'Secure https on every site',
                    'Sign in with your Anysio account',
                ],
            ],
        ],
        'steps_title' => 'From sign-up to a live website',
        'steps' => [
            ['label' => 'Start', 'title' => 'Start your free month', 'text' => 'Sign up with your Anysio account.'],
            ['label' => 'Choose', 'title' => 'Pick a template', 'text' => 'One made for businesses like yours.'],
            ['label' => 'Fill in', 'title' => 'Add your information', 'text' => 'Your words, photos, hours and contact details.'],
            ['label' => 'Publish', 'title' => 'Share your link', 'text' => 'Customers visit your site at its public link.'],
            ['label' => 'Keep', 'title' => 'Keep it running', 'text' => 'Stay on the monthly plan after your free month.'],
        ],
    ],

];
