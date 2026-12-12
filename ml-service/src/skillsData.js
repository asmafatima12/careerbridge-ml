// src/skillsData.js
// Skill dictionary. Format per entry: "Canonical Name|alias1|alias2|..."
// Every category has a typical learning time and a short learning tip (used by the skill-gap feature).

const CATEGORY_INFO = {
  'Programming Languages': { time: '3-4 weeks', tip: 'Follow a beginner course and build 2-3 small programs' },
  'Web Development': { time: '2-3 weeks', tip: 'Build a small project such as a portfolio site or a CRUD app' },
  'Databases': { time: '1-2 weeks', tip: 'Practice queries on a sample database' },
  'Data Science & AI': { time: '2-4 weeks', tip: 'Work through a hands-on notebook or a mini-project' },
  'Cloud & DevOps': { time: '1-3 weeks', tip: 'Use a free tier account and follow the official getting-started guide' },
  'Software Engineering': { time: '1-2 weeks', tip: 'Apply it in one of your existing projects' },
  'Mobile Development': { time: '3-4 weeks', tip: 'Build a simple app and publish it as a portfolio project' },
  'Cybersecurity': { time: '3-4 weeks', tip: 'Practice on beginner labs and capture-the-flag challenges' },
  'Design': { time: '2-3 weeks', tip: 'Redesign an existing app or poster as a practice piece' },
  'Marketing': { time: '1-3 weeks', tip: 'Take a free certification course and run a small campaign' },
  'Sales & Customer Service': { time: '1-2 weeks', tip: 'Practice with role-plays and add real examples to your resume' },
  'Finance & Accounting': { time: '2-4 weeks', tip: 'Take an introductory course and practice with sample statements' },
  'Human Resources': { time: '2-3 weeks', tip: 'Take an introductory HR course and review real case studies' },
  'Business & Management': { time: '2-3 weeks', tip: 'Take a short course and describe a project where you used it' },
  'Office & Administration': { time: '1 week', tip: 'Practice with templates and online tutorials' },
  'Healthcare': { time: '2-6 weeks', tip: 'Complete an accredited short course or certification' },
  'Engineering': { time: '3-4 weeks', tip: 'Practice with a hands-on project or simulation tool' },
  'Education': { time: '2-3 weeks', tip: 'Prepare a sample lesson plan and add it to your portfolio' },
  'Legal': { time: '3-4 weeks', tip: 'Study sample cases and practise drafting short documents' },
  'Hospitality & Operations': { time: '1-3 weeks', tip: 'Complete a short certification and gain practical exposure' },
  'Soft Skills': { time: 'ongoing', tip: 'Show it with concrete examples in your summary and experience' },
};

const BLOCKS = {
  'Programming Languages': [
    'Python|python3', 'Java', 'JavaScript|js|ecmascript|es6', 'TypeScript', 'C++|cpp', 'C#|csharp|c sharp',
    'C|c programming|c language', 'PHP', 'Ruby', 'Go|golang|go programming|go language', 'Rust', 'Swift',
    'Kotlin', 'R|r programming|r language|rstudio', 'MATLAB', 'Scala', 'Dart', 'Perl',
    'Bash|shell scripting|shell script', 'PowerShell', 'SQL|t-sql|tsql|pl/sql|plsql', 'VBA|visual basic',
    'Assembly|assembly language',
  ],
  'Web Development': [
    'HTML|html5', 'CSS|css3', 'Bootstrap', 'Tailwind CSS|tailwind', 'React|react.js|reactjs|react js',
    'Angular|angularjs', 'Vue.js|vue|vuejs', 'Next.js|nextjs', 'Node.js|nodejs|node js',
    'Express.js|expressjs|express js', 'Laravel', 'Django', 'Flask', 'Spring Boot|spring framework',
    'ASP.NET|asp.net|dotnet|.net core|.net framework', 'jQuery', 'REST API|restful|restful api|rest apis|restful apis',
    'GraphQL', 'WordPress', 'Responsive Design|responsive web design', 'AJAX', 'JSON', 'Webpack', 'SASS|scss',
    'Redux', 'WebSockets|websocket', 'Web Development|web development|web developer', 'Frontend Development|front end|frontend|front-end',
    'Backend Development|back end|backend|back-end', 'Full Stack Development|full stack|fullstack|full-stack',
  ],
  'Databases': [
    'MySQL', 'PostgreSQL|postgres', 'MongoDB|mongo', 'SQLite', 'Oracle Database|oracle db|oracle database',
    'SQL Server|microsoft sql server|mssql|ms sql', 'Redis', 'Firebase', 'Elasticsearch', 'Cassandra', 'DynamoDB',
    'NoSQL', 'Database Design|database management|dbms|database administration', 'Data Modeling|data modelling',
  ],
  'Data Science & AI': [
    'Machine Learning|ml', 'Deep Learning', 'Natural Language Processing|nlp', 'Computer Vision', 'TensorFlow',
    'PyTorch', 'Keras', 'Scikit-learn|sklearn|scikit learn', 'Pandas', 'NumPy', 'Matplotlib', 'Seaborn',
    'Data Analysis|data analytics', 'Data Visualization|data visualisation', 'Statistics|statistical analysis|statistical modeling',
    'Data Mining', 'Data Cleaning|data preprocessing|data wrangling', 'Feature Engineering', 'Power BI|powerbi',
    'Tableau', 'Excel|microsoft excel|ms excel|advanced excel', 'Big Data', 'Apache Spark|pyspark', 'Hadoop', 'ETL',
    'Data Warehousing|data warehouse', 'Jupyter|jupyter notebook', 'OpenCV', 'Hugging Face|huggingface',
    'Generative AI|genai|llm|llms|large language models', 'A/B Testing|ab testing', 'Predictive Modeling|predictive analytics|predictive modelling',
    'Reinforcement Learning', 'Artificial Intelligence|ai', 'Data Science',
  ],
  'Cloud & DevOps': [
    'AWS|amazon web services', 'Azure|microsoft azure', 'Google Cloud|gcp|google cloud platform', 'Docker', 'Kubernetes|k8s',
    'Git', 'GitHub', 'GitLab', 'CI/CD|cicd|continuous integration|continuous delivery', 'Jenkins', 'Terraform', 'Ansible',
    'Linux|unix', 'Nginx', 'Microservices|microservice', 'DevOps', 'Serverless', 'Cloud Computing',
    'Computer Networking|networking|tcp/ip|tcp ip', 'Virtualization|vmware', 'System Administration|sysadmin|systems administration',
  ],
  'Software Engineering': [
    'Object-Oriented Programming|oop|oops|object oriented programming|object oriented', 'Data Structures|data structures and algorithms|dsa',
    'Algorithms', 'Design Patterns', 'Unit Testing|unit tests|junit|pytest|jest', 'Test Automation|automation testing|automated testing',
    'Selenium', 'Manual Testing', 'Quality Assurance|qa', 'Postman', 'API Development|api design|api integration',
    'System Design', 'Version Control', 'Debugging|troubleshooting', 'Code Review', 'SDLC|software development life cycle',
    'Technical Documentation|technical writing', 'UML', 'Software Architecture', 'Agile', 'Scrum', 'Jira',
  ],
  'Mobile Development': ['Android|android development|android studio', 'iOS|ios development', 'Flutter', 'React Native'],
  'Cybersecurity': [
    'Cybersecurity|cyber security|information security|infosec', 'Network Security', 'Penetration Testing|pentesting|ethical hacking',
    'SIEM', 'Cryptography', 'Vulnerability Assessment',
  ],
  'Design': [
    'UI Design|ui|user interface|ui/ux', 'UX Design|ux|user experience|ux research', 'Figma', 'Adobe Photoshop|photoshop',
    'Adobe Illustrator|illustrator', 'Adobe XD', 'Wireframing|wireframes|wireframe', 'Prototyping|prototype|prototypes',
    'Graphic Design', 'Canva', 'Adobe InDesign|indesign', 'Video Editing|premiere pro|after effects', 'AutoCAD|auto cad',
    'SolidWorks', '3D Modeling|3d modelling|blender', 'Interior Design',
  ],
  'Marketing': [
    'Digital Marketing', 'SEO|search engine optimization|search engine optimisation', 'SEM|google ads|ppc|search engine marketing',
    'Social Media Marketing|social media management|social media', 'Content Marketing|content creation|content strategy',
    'Copywriting', 'Email Marketing', 'Google Analytics', 'Brand Management|branding|brand strategy', 'Market Research',
    'Marketing Strategy', 'Campaign Management|campaign planning', 'CRM|customer relationship management', 'Salesforce',
    'HubSpot', 'Public Relations|pr', 'Event Planning|event management',
  ],
  'Sales & Customer Service': [
    'Sales|b2b sales|b2c sales', 'Lead Generation', 'Negotiation', 'Account Management|client management|client relations',
    'Customer Service|customer support|customer care', 'Cold Calling', 'Business Development', 'Customer Relationship Building',
  ],
  'Finance & Accounting': [
    'Accounting', 'Bookkeeping', 'Financial Reporting|financial statements', 'Financial Analysis|financial modeling|financial modelling',
    'Budgeting|budget management|forecasting', 'Auditing|internal audit|audit', 'Taxation|tax preparation|tax compliance',
    'QuickBooks', 'SAP', 'Accounts Payable', 'Accounts Receivable', 'Payroll', 'GAAP', 'IFRS', 'Investment Analysis|portfolio management',
    'Credit Analysis', 'Compliance|regulatory compliance', 'Tally',
  ],
  'Human Resources': [
    'Recruitment|talent acquisition|recruiting|sourcing', 'Employee Relations', 'Onboarding', 'Performance Management|performance appraisal',
    'Training and Development|learning and development', 'HRIS', 'Compensation and Benefits|compensation|benefits administration',
    'Labor Law|employment law',
  ],
  'Business & Management': [
    'Project Management|project planning|project coordination', 'Product Management|product roadmap', 'Team Leadership|team management|people management|leading teams',
    'Strategic Planning|business strategy', 'Operations Management', 'Business Analysis|requirements gathering|requirements analysis',
    'Stakeholder Management', 'Process Improvement|lean|six sigma|continuous improvement', 'Risk Management', 'Change Management',
    'Supply Chain Management|supply chain', 'Inventory Management|inventory control', 'Logistics', 'Procurement|purchasing|vendor management',
    'Quality Control|quality management', 'MS Project|microsoft project',
  ],
  'Office & Administration': [
    'Microsoft Office|ms office|office suite', 'Microsoft Word|ms word', 'PowerPoint|microsoft powerpoint|ms powerpoint',
    'Google Workspace|google docs|google sheets|g suite', 'Data Entry', 'Typing', 'Scheduling|calendar management',
    'Record Keeping|filing|records management', 'Office Administration|administrative support',
  ],
  'Healthcare': [
    'Patient Care', 'Clinical Research', 'Electronic Health Records|ehr|emr|electronic medical records', 'CPR|basic life support|bls',
    'Medical Terminology', 'Phlebotomy', 'Nursing', 'HIPAA', 'Pharmacology', 'Medical Coding|icd-10|icd 10|cpt coding',
    'Patient Assessment', 'Infection Control', 'Mental Health|counseling|counselling',
  ],
  'Engineering': [
    'Mechanical Design', 'CAD|computer aided design', 'Electrical Engineering', 'Circuit Design|pcb design', 'PLC|plc programming',
    'Civil Engineering', 'Structural Analysis', 'HVAC', 'Welding', 'Manufacturing|production planning', 'Lean Manufacturing',
    'Maintenance|preventive maintenance', 'Cost Estimation|estimating|project estimation', 'Workplace Safety|health and safety|osha|safety',
    'Embedded Systems|embedded c|microcontrollers|arduino', 'IoT|internet of things', 'Robotics',
  ],
  'Education': ['Teaching|classroom management|lesson planning', 'Curriculum Development|curriculum design', 'Tutoring', 'Student Assessment'],
  'Legal': ['Legal Research', 'Contract Drafting|contract management|contracts|contract review', 'Litigation', 'Legal Writing', 'Intellectual Property'],
  'Hospitality & Operations': [
    'Food Safety|haccp|food handling', 'Menu Planning', 'Kitchen Management', 'Hospitality', 'Fitness Training|personal training',
    'Nutrition|dietary planning', 'Commercial Driving|cdl', 'Forklift Operation|forklift', 'Warehouse Operations|warehousing',
  ],
  'Soft Skills': [
    'Communication|verbal communication|written communication|communication skills', 'Leadership', 'Teamwork|collaboration|team player',
    'Problem Solving|problem solving skills|analytical skills', 'Critical Thinking', 'Time Management|prioritization',
    'Adaptability|flexibility', 'Creativity', 'Attention to Detail|detail oriented|detail-oriented', 'Decision Making', 'Emotional Intelligence',
    'Conflict Resolution', 'Multitasking', 'Self-Motivation|self motivated|self-motivated', 'Interpersonal Skills',
    'Organization|organizational skills|organisational skills', 'Mentoring|coaching', 'Research|research skills', 'Report Writing|writing',
    'Public Speaking|presentation skills|presentations',
  ],
};

module.exports = { CATEGORY_INFO, BLOCKS };
