<?php
require_once __DIR__ . '/../includes/research_news.php';
require_once __DIR__ . '/../app/Services/ResearchNewsService.php';
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only.\n");}
try{
  $network=!in_array('--no-network',$argv,true);
  $d=rdi_research_news_diagnostics($network);
  echo "RDI Phase 12 Research News Diagnostic\n";
  echo "PHP: ".PHP_VERSION."\n";
  echo "Database: ".$d['database']."\n";
  echo "research_news: ".$d['researchTable']."\n";
  echo "Phase 12 columns: ".$d['phase12Columns']."\n";
  echo "Review queue query: ".($d['queueQuery']??'unknown')."\n";
  if(!empty($d['queueError']))echo "Queue detail: ".$d['queueError']."\n";
  echo "cURL: ".(!empty($d['curl'])?'ON':'OFF')."\n";
  echo "SimpleXML: ".(!empty($d['simpleXml'])?'ON':'OFF')."\n";
  if($network){
    echo "arXiv: ".($d['arxiv']??'not tested')."\n";
    if(!empty($d['arxivError']))echo "arXiv detail: ".$d['arxivError']."\n";
    echo "Crossref: ".($d['crossref']??'not tested')."\n";
    if(!empty($d['crossrefError']))echo "Crossref detail: ".$d['crossrefError']."\n";
  }
  $st=db()->prepare("SELECT review_status,COUNT(*) c FROM research_news GROUP BY review_status");$st->execute();foreach($st->fetchAll() as $r)echo $r['review_status'].": ".$r['c']."\n";
  $settings=rdi_setting_map();echo "Sources: ".($settings['newsSources']??'not set')."\n";echo "Topics: ".($settings['newsTopics']??'not set')."\n";echo "Title threshold: ".($settings['newsTitleSimilarityThreshold']??'not set')."\n";echo "Minimum relevance: ".($settings['newsMinimumRelevanceScore']??'not set')."\n";
  exit(($d['phase12Columns']==='ok'&&($d['queueQuery']??'')==='ok')?0:2);
}catch(Throwable $e){fwrite(STDERR,"Diagnostic failed: ".$e->getMessage()."\n");exit(1);}
