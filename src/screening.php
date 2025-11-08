<?php
// src/screening.php
require_once __DIR__ . '/db.php';


function run_screening_engine(PDO $pdo, int $job_id, string $resume_text): float {
    // Sanitize and normalize the resume text for matching
    $normalized_text = strtolower(trim($resume_text));

 
    $keywords = [];
    
    // Get job-specific keywords
    $stmt_job = $pdo->prepare("SELECT keyword, weight FROM screening_keywords WHERE job_id = ?");
    $stmt_job->execute([$job_id]);
    $keywords = array_merge($keywords, $stmt_job->fetchAll());

  
    $stmt_global = $pdo->prepare("SELECT keyword, weight FROM screening_keywords WHERE job_id IS NULL");
    $stmt_global->execute();
    $keywords = array_merge($keywords, $stmt_global->fetchAll());

    if (empty($keywords)) {
        return 0.0; 
    }

    $total_score = 0.0;
    
    // 2. Calculate Score
    foreach ($keywords as $kw) {
        $keyword = strtolower($kw['keyword']);
        $weight = (float)$kw['weight'];
        
      
        $matches = preg_match_all('/\b' . preg_quote($keyword, '/') . '\b/', $normalized_text);

        if ($matches > 0) {
           
            $total_score += $weight;
            
           
        }
    }

  
    return round($total_score, 2);
}