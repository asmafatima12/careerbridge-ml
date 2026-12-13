Step 9 - Student ML pages (PHP) + demo jobs

Extract this zip into:  C:\xampp_ml\htdocs\CareerBridge_ML
(Replace resume-builder.php and student-dashboard.php when Windows asks.)

New files:
  includes/ml.php                      helper that talks to the ML API and saves each student's analysis
  ml-analysis.php                      resume analysis page (upload / built resume / paste)
  ml-recommendations.php               recommended jobs and internships with match scores
  ml-skill-gap.php                     skill gap for one job
  ml-service/scripts/07_make_seed_sql.js   creates seed_jobs.sql (about 250 demo jobs + demo recruiter)

Changed files:
  resume-builder.php                   + "Analyze with AI" button
  student-dashboard.php                + 3 AI cards
