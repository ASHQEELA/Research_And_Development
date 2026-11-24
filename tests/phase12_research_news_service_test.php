<?php
require_once __DIR__ . '/../app/Services/ResearchNewsService.php';
function ok12($cond,$msg){if(!$cond){fwrite(STDERR,"FAIL: $msg\n");exit(1);}echo "PASS: $msg\n";}
class FakeResearchNewsRepo12 {
  public $rows=array();
  function exactIdentifier($doi,$arxiv){foreach($this->rows as $r){if($doi&&!empty($r['doi'])&&strtolower($r['doi'])===strtolower($doi))return $r;if($arxiv&&!empty($r['arxiv_id'])&&strtolower($r['arxiv_id'])===strtolower($arxiv))return $r;}return null;}
  function recentCandidates($limit=1000){return array_values($this->rows);}
  function insert($r){if(isset($this->rows[$r['id']]))return null;$this->rows[$r['id']]=$r;return $r;}
}
$repo=new FakeResearchNewsRepo12();$svc=new ResearchNewsService($repo);
ok12($svc->canonicalTitle('The Future of AI: A Study on Vision')==='future ai study vision','canonical title removes punctuation and stopwords');
ok12($svc->normalizeDoi('https://doi.org/10.1000/ABC.1')==='10.1000/abc.1','DOI normalization');
ok12($svc->normalizeArxiv('https://arxiv.org/abs/2601.12345v2')==='2601.12345','arXiv normalization strips version');
ok12($svc->similarity('Deep Learning for Medical Images','Deep Learning for Medical Image Analysis')>=80,'title similarity detects near duplicates');
$settings=array('newsTopics'=>'Machine Learning,Computer Vision','newsTitleSimilarityThreshold'=>'85','newsMinimumRelevanceScore'=>'0','newsMaxItems'=>'5');
$items=array(
 array('id'=>'a','title'=>'Machine Learning for Computer Vision','abstract'=>'A computer vision study using machine learning.','summary'=>'Summary A','category'=>'Computer Vision','source'=>'arXiv','sourceType'=>'arxiv','arxivId'=>'2601.10001','doi'=>null,'url'=>'https://arxiv.org/abs/2601.10001','publishedAt'=>date('c')),
 array('id'=>'b','title'=>'Machine Learning for Computer Vision: A Study','abstract'=>'Related study.','summary'=>'Summary B','category'=>'Computer Vision','source'=>'Crossref','sourceType'=>'crossref','arxivId'=>null,'doi'=>'10.1000/test-b','url'=>'https://doi.org/10.1000/test-b','publishedAt'=>date('c'))
);
$r=$svc->ingest($items,$settings,true);
ok12($r['imported']===1,'first unique item enters review queue');
ok12($r['duplicates']===1,'near-title duplicate is flagged');
ok12($repo->rows['a']['review_status']==='pending','new unique item is pending review');
ok12($repo->rows['b']['review_status']==='duplicate'&&$repo->rows['b']['duplicate_of_id']==='a','duplicate links to original');
ok12($repo->rows['a']['relevance_score']>0,'relevance score is computed');
ok12($repo->rows['a']['ai_generated']===1,'AI summary flag is retained');
echo "Phase 12 research-news service tests passed.\n";
