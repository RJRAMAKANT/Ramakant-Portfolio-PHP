<?php
// Default content = exactly what the current portfolio shows. Used on first install and as fallback.
return [
 'settings' => [
  'site_title' => 'RJ – Full-Stack Developer · Healthcare Data Platforms',
  'brand_name' => 'RJ', 'brand_initials' => 'RJ',
  'hero_badge' => 'Available for new projects',
  'hero_title_1' => 'Software for', 'hero_title_2' => 'healthcare data.',
  'hero_lead' => 'I’m RJ, a full-stack developer building the registry platform that helps hospitals across India track and understand stroke care.',
  'hero_roles' => "Java Spring Boot developer\nFull-stack developer\nAndroid app builder\nHealthcare tech enthusiast",
  's1_n' => '6', 's1_s' => '', 's1_l' => 'Registry tools',
  's2_n' => '4', 's2_s' => '+', 's2_l' => 'Years of coding',
  's3_n' => '100', 's3_s' => '%', 's3_l' => 'Data-quality focus',
  'about_sub' => 'Turning complex medical records into tools people can trust.',
  'about_p1' => 'I work on the Hospital-Based Stroke Registry (HBSR), building and maintaining features that hospitals use every day.',
  'about_p2' => 'My focus is the layer between raw records and real decisions: analyzers, comparators, dashboards and checks that keep data accurate.',
  'about_checks' => "Robust Java and Spring Boot back-ends\nSQL design with MySQL and SQL Server\nClean React and responsive front-ends\nDocker, Git and GitHub in every workflow\nAndroid apps and clear data dashboards",
  'edu_sub' => 'My academic background and training.',
  'email' => 'your.email@example.com', 'phone' => '+91 00000 00000',
  'youtube' => 'https://youtube.com/@your-channel', 'instagram' => 'https://instagram.com/your-handle',
  'github' => 'https://github.com/your-username', 'linkedin' => 'https://linkedin.com/in/your-name',
  'location_text' => 'Mysuru, Karnataka, India', 'map_lat' => '12.3052', 'map_lng' => '76.6552',
  'notify_email' => '', 'photo' => '',
  'footer_text' => '© 2026 RJ · All rights reserved',
  'show_counter' => '1',
  'cert_sub' => 'Courses and certifications I have completed.',
  'explore_items' => "🤖 AI & LLMs\n☁️ Cloud\n🔌 REST APIs",
  'orbit_outer' => 'react,docker,android,git', 'orbit_inner' => 'java,spring-boot,mysql',
 ],
 'projects' => [
  ['HBSR Registry Platform','heart','web data','Core stroke registry with an instant post-save QC check.','Hospitals enter stroke cases and get validation feedback right after saving, which keeps registry data clean from the start.','Web app,SQL Server,Validation'],
  ['Question Explorer','drag','data web','Drag questions onto a canvas to see counts and charts.','An analytics tool that shows per-question counts and percentages, with an on-demand chart for any question.','Analytics,Chart.js,Drag and drop'],
  ['District Record Analyzer','map','data','State and district case breakdowns in one drag.','Breaks cases down by sex, vital status, first-ever or recurrent stroke and stroke type for every reporting center.','Insights,Filters,Reporting'],
  ['Record Comparator','merge','data web','Side-by-side merge of duplicate records.','Compares duplicate reference-number records field by field and lets reviewers merge the right values.','Data QC,Merge'],
  ['StrokeBot','bot','ai','A stroke-focused AI chatbot.','Answers questions from the registry’s summary data in plain language.','AI,Chatbot'],
  ['Center Status Dashboard','dash','web data','Live login state and record checks per center.','Shows which centers are active, their reference sequence and record-count validation at a glance.','Dashboard,Monitoring'],
  ['iFogSim Dashboard','cloud','java','Java Swing dashboard for fog computing results.','A desktop GUI that presents fog computing simulation results in one clear dashboard.','Java,Swing,Simulation'],
  ['Match Finder','ball','web','Find an opponent for your game.','Users create matches and others request to join as the opponent.','Web,Matchmaking'],
 ],
 'education' => [
  ['cap','20XX – 20XX','B.E. / B.Tech in Computer Science','Your University, City','Core focus: software engineering, databases and web development.'],
  ['book','20XX – 20XX','Higher Secondary (Class 12)','Your College, City','Stream and percentage or grade go here.'],
  ['cert','20XX','Certifications and training','Course or issuer name','Add any Java, Spring Boot, SQL or Docker courses here.'],
 ],
 'experience' => [
  ['Present','Developer, HBSR platform','Building and maintaining features across the stroke registry web application.'],
  ['Ongoing','Analytics and data quality','Created analyzers, a duplicate-record comparator and a post-save QC check.'],
  ['Ongoing','Dashboards and monitoring','Built count cards, charts and live status views for registry centers.'],
 ],
 'skills' => [
  // [kind, name, percent, logos, icon]   kind: top = progress card, logo = scrolling logo row, icon = scrolling icon row
  ['top','Java & Spring Boot',92,'java,spring-boot',''],['top','SQL Server & MySQL',88,'sql-server,mysql',''],['top','Web Technologies',86,'html5,css3,javascript',''],['top','React',82,'react',''],
  ['logo','Java',0,'java',''],['logo','Spring Boot',0,'spring-boot',''],['logo','React',0,'react',''],['logo','MySQL',0,'mysql',''],['logo','SQL Server',0,'sql-server',''],['logo','Docker',0,'docker',''],['logo','Android',0,'android',''],
  ['logo','JavaScript',0,'javascript',''],['logo','HTML5',0,'html5',''],['logo','CSS3',0,'css3',''],['logo','Git',0,'git',''],['logo','GitHub',0,'github',''],['logo','Postman',0,'postman',''],['logo','IntelliJ',0,'intellij',''],
  ['icon','REST APIs',0,'','api'],['icon','Database Design',0,'','db'],['icon','Dashboards',0,'','dash'],['icon','AI Chatbots',0,'','bot'],['icon','Data Validation',0,'','shield'],['icon','Android Apps',0,'','resp'],['icon','Reporting',0,'','doc'],['icon','Data Analytics',0,'','map'],['icon','Automation',0,'','spark'],
 ],
 'certificates' => [
  // [title, issuer, issued_on, credential_id, credential_url, description]
  ['Java Programming Certification','Your platform / institute','2024','','','Replace this sample with your own certificate. Add what you learned and how long the course was.'],
  ['Spring Boot Developer Course','Your platform / institute','2024','','','Replace this sample with your own certificate details.'],
  ['SQL & Database Design','Your platform / institute','2023','','','Replace this sample with your own certificate details.'],
 ],
];
