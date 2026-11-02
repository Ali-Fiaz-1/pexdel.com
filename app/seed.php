<?php
declare(strict_types=1);

// Placeholder team leads. Names are dummy data until PEXDEL sends the real ones; photos are added later.
function team_leads(): array {
    $leads=[
      ['Ahmed Raza','Chief Executive Officer','Leadership'],
      ['Mariam Iqbal','HR Lead','People & operations'],
      ['Usman Tariq','Development Lead','Engineering'],
      ['Hira Ahmed','Design Lead','Design'],
      ['Bilal Khan','SEO Lead','Digital marketing'],
      ['Ayesha Noor','Social Media Lead','Digital marketing'],
      ['Hamza Sheikh','Project Management Lead','Delivery'],
      ['Fatima Zahid','Business Development Lead','Sales'],
    ];
    $out=[];
    foreach($leads as $i=>[$name,$title,$department])$out[]=['name'=>$name,'title'=>$title,'department'=>$department,'bio'=>'Placeholder profile. The name, short biography and photo will be updated soon.','image'=>'','linkedin'=>'','published'=>true,'sample'=>true,'sort'=>$i];
    return $out;
}
// Privacy policy page (editable in Admin > Pages > Privacy policy).
function privacy_page(): array {
    $body = <<<'TXT'
This policy explains what information the PEXDEL website collects, why we collect it and how we look after it.

## Who we are
PEXDEL is a creative and digital agency based in Lahore, Pakistan. For any privacy question, contact us at hr@pexdel.com or +92 328 1648517.

## Information we collect
- Contact form: your name, email address, the topic you choose and your message.
- Job applications: your name, email, phone number, city, current job title, years of experience, expected salary, start date, LinkedIn and portfolio links, cover letter, CV and any documents you choose to upload.
- Basic technical data: like most websites, our server records standard information such as your IP address and browser type to keep the site secure and working properly.

We do not ask for sensitive information such as religion, health or bank details. Please do not include it in your CV or documents.

## How we use your information
- To reply to your message or enquiry.
- To review your application for the role you applied for, contact you about it and arrange interviews.
- To keep the website secure, for example by limiting repeated form submissions.

We do not sell your information and we do not use it for advertising.

## Who can see it
Only authorised PEXDEL staff who manage recruitment and enquiries can see your messages, applications and documents. CVs and documents are stored privately and are not available to the public. We may share information with service providers who host our website, only as far as needed to run it.

## How long we keep it
- Messages: up to 12 months, unless an ongoing conversation needs them for longer.
- Job applications and documents: up to 12 months after the role is filled, so we can consider you for similar roles. You can ask us to delete them sooner.

## Your choices and rights
You can ask us to see, correct or delete the information you have sent us, or to withdraw your application at any time. Email hr@pexdel.com and we will respond as soon as we can.

## Cookies
This website uses one essential cookie to keep forms secure and to keep staff signed in to the admin area. It does not use advertising or tracking cookies.

## Changes to this policy
We may update this policy from time to time. The latest version is always on this page.
TXT;
    return ['eyebrow'=>'YOUR PRIVACY','title'=>'Privacy policy','intro'=>'Last updated: '.date('j F Y'),'section_title'=>'','body'=>$body,'slug'=>'privacy-policy','published'=>true];
}
// Placeholder job openings until HR sends the real positions. They accept applications so the flow can be used now.
function sample_jobs(): array {
    $benefits="Competitive monthly salary, reviewed yearly\nPaid leave and public holidays\nFriendly, supportive team in Lahore\nLearning sessions and room to grow\nModern tools and a comfortable workspace";
    $jobs=[
      ['Frontend Developer','Engineering','Full-time','Build fast, accessible and responsive websites for PEXDEL clients.',
       "You will turn designs into clean, responsive websites and web apps. You will work closely with our designers and SEO team to deliver pages that look great, load quickly and work well on every device.",
       "Build responsive pages from Figma designs using HTML, CSS and JavaScript\nDevelop and customise WordPress themes and plugins\nImprove page speed, accessibility and Core Web Vitals\nFix bugs and keep client websites up to date\nWork with designers and SEO specialists on each project",
       "1+ year of frontend development experience (strong freshers are welcome to apply)\nGood knowledge of HTML, CSS, JavaScript and responsive design\nExperience with WordPress; React or another framework is a plus\nUnderstanding of Git and basic SEO best practices\nA portfolio or GitHub profile with your work"],
      ['UI/UX Designer','Design','Full-time','Design clear, user-friendly websites and app screens that help clients grow.',
       "You will design website and app experiences from first wireframe to final screen. You will research what users need, create layouts in Figma and hand off polished designs to our developers.",
       "Create wireframes, user flows and high-fidelity designs in Figma\nDesign landing pages, websites and mobile app screens\nBuild and maintain simple design systems and style guides\nPresent design ideas to the team and clients\nWork with developers to make sure designs are built correctly",
       "1–3 years of UI/UX or web design experience\nStrong Figma skills and an eye for layout, typography and colour\nBasic understanding of user research and usability\nKnowledge of responsive and mobile-first design\nA portfolio showing your design process and final work"],
      ['Graphic Design Intern','Design','Internship','Learn and grow by creating social media posts, logos and print designs.',
       "A paid internship for a creative student or fresh graduate. You will support our design team on real client work and build a strong portfolio with guidance from experienced designers.",
       "Design social media posts, banners and ad creatives\nHelp with logo ideas, brand materials and print designs\nPrepare files for print and online use\nTake feedback and improve designs with the team\nKeep design files organised",
       "A student or fresh graduate in graphic design or a related field\nWorking knowledge of Adobe Photoshop and Illustrator (Canva is a plus)\nInterest in typography, layout and colour\nWillingness to learn and take feedback\nA portfolio or a few samples of your work"],
    ];
    $out=[];
    foreach($jobs as $i=>[$title,$dept,$type,$summary,$body,$resp,$req])$out[]=['title'=>$title,'department'=>$dept,'employment'=>$type,'location'=>'Lahore, Pakistan','workplace'=>'On-site','summary'=>$summary,'body'=>$body,'responsibilities'=>$resp,'requirements'=>$req,'benefits'=>$type==='Internship'?"Paid internship with a monthly stipend\nMentoring from experienced designers\nReal client projects for your portfolio\nInternship certificate; chance of a full-time role":$benefits,'apply_email'=>'','closing_date'=>'','published'=>true,'sample'=>true,'status'=>'open','sort'=>$i];
    return $out;
}
function seed_content(PDO $db): void {
    $settings = [
        'company'=>'PEXDEL', 'tagline'=>'Good work. Great people.', 'email'=>'hr@pexdel.com', 'phone'=>'+92 328 1648517', 'whatsapp'=>'', 'address'=>'Lahore, Pakistan',
        'instagram_url'=>'https://www.instagram.com/pexdelsolutions/', 'facebook_url'=>'https://www.facebook.com/pexdelsolutions', 'pinterest_url'=>'https://www.pinterest.com/pexdel/', 'threads_url'=>'https://www.threads.com/@pexdelsolutions', 'linkedin_url'=>'https://www.linkedin.com/company/107535713/', 'careers_email'=>'hr@pexdel.com',
        'yellow'=>'#fce300','orange'=>'#fa571b','charcoal'=>'#21262d', 'social_interval'=>15, 'graph_version'=>'v25.0',
        'ig_mode'=>'instagram','ig_account_id'=>'','fb_page_id'=>'','social_last_sync'=>null,'social_last_error'=>'',
    ];
    foreach ($settings as $key=>$value) setting($key,$value,true);
    $pages = [
      'home'=>['eyebrow'=>'THE PEOPLE BEHIND THE POSSIBILITIES','title'=>'Good work.\nGreat people.','intro'=>'A closer look at the people, ideas and everyday moments that make PEXDEL. Come for the work. Stay for the journey.','section_title'=>'More than the work.','body'=>'Our best ideas start with people who are curious, generous and ready to build something together. Explore life at PEXDEL, meet the team and find your next opportunity.'],
      'about-us'=>['eyebrow'=>'GET TO KNOW PEXDEL','title'=>'Built on ideas.\nPowered by people.','intro'=>'We bring thoughtful design and practical technology together, with people at the heart of how we work.','section_title'=>'A shared way of working.','body'=>'We care about clear communication, useful ideas and work we can stand behind. From the first conversation to the final detail, we make room for different perspectives and keep learning along the way.'],
      'life-at-pexdel'=>['eyebrow'=>'INSIDE PEXDEL','title'=>'The moments\nbetween milestones.','intro'=>'People, celebrations, learning sessions and everyday life. This is where our story keeps growing.','section_title'=>'Life, as it happens.','body'=>'A place for team moments, company updates and the events that bring us together.'],
      'career'=>['eyebrow'=>'MAKE YOUR NEXT MOVE','title'=>'Bring your ideas.\nFind your people.','intro'=>'Explore opportunities to learn, contribute and build meaningful work with PEXDEL.','section_title'=>'Find your next chapter.','body'=>'We value curiosity, care and the willingness to improve. Read each opening, get to know the role and tell us what you would bring.'],
      'team'=>['eyebrow'=>'THE PEOPLE OF PEXDEL','title'=>'Different strengths.\nOne shared direction.','intro'=>'Get to know the people behind the ideas, the details and the everyday progress.','section_title'=>'Meet the team.','body'=>'Designers, developers and collaborators, bringing different perspectives to the same table.'],
      'contact-us'=>['eyebrow'=>'LET’S START A CONVERSATION','title'=>'Good things start\nwith hello.','intro'=>'Have a project in mind, a question about PEXDEL or something you would like to share? We would love to hear from you.','section_title'=>'Tell us what’s on your mind.','body'=>'Send a message and our team can follow up using the contact details you provide.'],
    ];
    foreach($pages as $slug=>$payload) save_entry('page', array_merge($payload,['slug'=>$slug,'published'=>true]),null,$slug);
    foreach(['workplace-collaboration','learning-workshop','team-celebration','creative-process','office-studio','team-conversation']as $i=>$name)save_entry('media',['title'=>ucwords(str_replace('-',' ',$name)).' (AI preview)','alt'=>'AI-generated illustrative '.str_replace('-',' ',$name),'image'=>'/assets/img/workplace/'.$name.'.webp','page'=>'library','section'=>'gallery','published'=>true,'sort'=>-20+$i,'sample'=>true],null,'workplace-'.$name);
    $stories=[
      ['A little space for big ideas','Culture','about-us-01','The best conversations do not always start in a meeting. This sample story is a place for the small moments and shared ideas that shape a working day.'],
      ['Learning something new, together','Learning','about-us-06','A preview of a team learning session. Replace this sample with your workshop photos, topics and the ideas your team takes away.'],
      ['Making room to celebrate','Events','about-us-08','A sample event story for team celebrations, milestones and getting together. Add your own photographs and event details from the admin panel.'],
      ['Ideas, sketches and the next step','Behind the scenes','about-us-03','A sample behind-the-scenes update. Share the process, the experiments and the people behind your next idea.'],
      ['A new chapter at PEXDEL','Company news','overview-graphic-design','Use this sample update as a starting point for real company news, announcements and the moments worth sharing.'],
      ['The people make the difference','Culture','about-us-05','A sample culture story. This space is ready for real team photographs, everyday moments and the voices of PEXDEL.'],
    ];
    foreach($stories as $i=>$s) save_entry('post',['title'=>$s[0],'category'=>$s[1],'image'=>'/assets/img/workplace/'.workplace_name($s[2]).'.webp','summary'=>$s[3],'body'=>$s[3],'date'=>date('Y-m-d',strtotime('-'.($i*3).' days')),'location'=>'','published'=>true,'featured'=>$i<3,'sample'=>true,'sort'=>$i],null);
    foreach(sample_jobs() as $job) save_entry('job',$job,null);
    foreach(team_leads() as $lead) save_entry('team',$lead,null);
    foreach(['A look inside the creative process.','Small moments. Shared ideas.','Another reason to keep learning.'] as $i=>$caption) save_entry('social',['platform'=>$i===1?'Facebook':'Instagram','caption'=>$caption,'image'=>'/assets/img/workplace/'.['workplace-collaboration','learning-workshop','team-conversation'][$i].'.webp','url'=>'','date'=>date('Y-m-d'),'published'=>true,'sample'=>true,'external_id'=>'sample-'.$i],null);
}
