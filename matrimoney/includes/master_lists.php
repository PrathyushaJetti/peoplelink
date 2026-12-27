<?php
/* First values of the central lists. They are added once (see migrations.php); after that the admin adds, renames,
   hides or merges them in Admin -> Master Data. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_MASTER_LISTS = [
    // Qualification / Degree / Course
    'qualification' => ['Below 10th', '10th / SSC', 'Intermediate / 12th', 'ITI', 'Polytechnic Diploma', 'Diploma', 'D.Ed', 'D.Pharm', 'D.El.Ed', 'GNM',
        'B.Tech', 'B.E', 'B.Sc', 'B.Sc Nursing', 'B.Sc Agriculture', 'B.Com', 'B.A', 'BBA', 'BBM', 'BCA', 'B.Ed', 'B.P.Ed', 'B.Arch', 'B.Des', 'BFA', 'B.Pharm', 'B.V.Sc', 'BPT', 'BHM', 'BSW', 'LLB', 'BA LLB',
        'MBBS', 'BDS', 'BAMS', 'BHMS', 'BUMS', 'Pharm.D', 'MD', 'MS (Medical)', 'MDS', 'DM', 'M.Ch',
        'M.Tech', 'M.E', 'MS', 'M.Sc', 'M.Com', 'M.A', 'MBA', 'PGDM', 'MCA', 'M.Ed', 'M.Pharm', 'M.Arch', 'MSW', 'MPT', 'LLM', 'M.Phil', 'Ph.D',
        'CA', 'CMA / ICWA', 'CS', 'CFA', 'ACCA', 'PG Diploma', 'Certificate Course'],
    'specialization' => ['Computer Science', 'Information Technology', 'Artificial Intelligence', 'Data Science', 'Cyber Security', 'Cloud Computing', 'Electronics and Communication', 'Electrical and Electronics', 'Mechanical',
        'Civil', 'Chemical', 'Automobile', 'Aeronautical', 'Biotechnology', 'Biomedical', 'Mining', 'Textile Technology', 'Food Technology', 'Agriculture', 'Horticulture', 'Veterinary Science',
        'Finance', 'Accounting', 'Taxation', 'Auditing', 'Marketing', 'Human Resources', 'Operations', 'International Business', 'Business Analytics', 'Supply Chain', 'Banking', 'Hospital Administration',
        'Mathematics', 'Statistics', 'Physics', 'Chemistry', 'Botany', 'Zoology', 'Microbiology', 'Biochemistry', 'Economics', 'Commerce', 'History', 'Political Science', 'Public Administration', 'Psychology', 'Sociology', 'Geography',
        'Telugu', 'English', 'Hindi', 'Sanskrit', 'Journalism', 'General Medicine', 'General Surgery', 'Paediatrics', 'Gynaecology', 'Cardiology', 'Orthopaedics', 'Dermatology', 'Neurology', 'Ophthalmology', 'ENT', 'Radiology',
        'Anaesthesiology', 'Psychiatry', 'Pathology', 'Dentistry', 'Physiotherapy', 'Nursing', 'Pharmacy', 'Criminal Law', 'Civil Law', 'Corporate Law', 'Architecture', 'Interior Design', 'Fashion Design', 'Graphic Design', 'Fine Arts', 'Music', 'Physical Education'],
    'occupation' => ['Software Engineer', 'Government Employee', 'Private Employee', 'Business', 'Self-Employed', 'Farmer', 'Teacher', 'Lecturer', 'Professor', 'Doctor', 'Dentist', 'Nurse', 'Pharmacist', 'Lab Technician', 'Physiotherapist',
        'Advocate', 'Chartered Accountant', 'Accountant', 'Bank Employee', 'Insurance Agent', 'Civil Engineer', 'Mechanical Engineer', 'Electrical Engineer', 'Architect', 'Interior Designer', 'Contractor', 'Builder', 'Real Estate',
        'Police', 'Army / Defence', 'Railway Employee', 'Journalist', 'Photographer', 'Videographer', 'Artist', 'Musician', 'Actor', 'Writer', 'Designer', 'Shop Owner', 'Trader', 'Jeweller', 'Tailor', 'Weaver', 'Carpenter',
        'Electrician', 'Plumber', 'Painter', 'Mechanic', 'Driver', 'Mason', 'Welder', 'Potter', 'Barber / Salon', 'Beautician', 'Chef / Cook', 'Caterer', 'Event Manager', 'Priest', 'Social Worker', 'Politician', 'Consultant',
        'Sales Executive', 'Marketing Executive', 'Human Resources', 'Data Entry Operator', 'Office Assistant', 'Security Guard', 'Daily Wage Worker', 'Homemaker', 'Student', 'Retired', 'Not Working'],
    'designation' => ['Chairman', 'Managing Director', 'Chief Executive Officer', 'Chief Technology Officer', 'Chief Financial Officer', 'Director', 'Partner', 'Proprietor', 'Founder', 'Vice President', 'General Manager', 'Senior Manager', 'Manager', 'Assistant Manager',
        'Branch Manager', 'Project Manager', 'Product Manager', 'Operations Manager', 'HR Manager', 'Sales Manager', 'Marketing Manager', 'Accounts Manager', 'Team Lead', 'Technical Lead', 'Supervisor', 'Officer', 'Senior Officer', 'Section Officer',
        'Software Engineer', 'Senior Software Engineer', 'Software Developer', 'Web Developer', 'Mobile App Developer', 'Test Engineer', 'DevOps Engineer', 'Data Analyst', 'Data Scientist', 'Business Analyst', 'System Administrator', 'Network Engineer', 'Technical Support',
        'Site Engineer', 'Assistant Engineer', 'Executive Engineer', 'Junior Engineer', 'Quality Engineer', 'Production Engineer', 'Accountant', 'Senior Accountant', 'Auditor', 'Cashier', 'Clerk', 'Junior Assistant', 'Senior Assistant', 'Office Assistant', 'Receptionist',
        'Principal', 'Vice Principal', 'Professor', 'Associate Professor', 'Assistant Professor', 'Lecturer', 'School Teacher', 'Head Master', 'Consultant Doctor', 'Resident Doctor', 'Staff Nurse', 'Pharmacist', 'Lab Technician',
        'Tahsildar', 'Village Revenue Officer', 'Panchayat Secretary', 'Constable', 'Sub Inspector', 'Circle Inspector', 'Sales Executive', 'Marketing Executive', 'HR Executive', 'Customer Support Executive', 'Relationship Manager',
        'Graphic Designer', 'UI / UX Designer', 'Content Writer', 'Data Entry Operator', 'Store Manager', 'Field Officer', 'Technician', 'Machine Operator', 'Driver', 'Delivery Executive', 'Trainee', 'Intern'],
    'gothram' => ['Agastya', 'Angirasa', 'Atreya', 'Atri', 'Badarayana', 'Bharadwaja', 'Bhargava', 'Bhrigu', 'Dhananjaya', 'Garga', 'Gargeya', 'Gautama', 'Harita', 'Haritasa', 'Jamadagni', 'Kanva', 'Kapila', 'Kashyapa', 'Kaundinya', 'Kousika', 'Kutsa', 'Lohita',
        'Mandavya', 'Markandeya', 'Moudgalya', 'Mudgala', 'Naidhruva', 'Parasara', 'Pulastya', 'Salankayana', 'Sandilya', 'Sankhyayana', 'Saunaka', 'Srivatsa', 'Upamanyu', 'Vadhula', 'Valmiki', 'Vasishta', 'Vatsa', 'Viswamitra'],
];
