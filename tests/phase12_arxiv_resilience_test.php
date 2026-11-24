<?php
require_once __DIR__ . '/../includes/research_news.php';
function okArxiv($cond,$msg){if(!$cond){fwrite(STDERR,"FAIL: $msg\n");exit(1);}echo "PASS: $msg\n";}
$xml='<?xml version="1.0" encoding="UTF-8"?>'
    .'<feed xmlns="http://www.w3.org/2005/Atom" xmlns:arxiv="http://arxiv.org/schemas/atom">'
    .'<entry><id>https://arxiv.org/abs/2611.12345v2</id><title>Resilient Research Feed Test</title>'
    .'<summary>Testing the arXiv Atom parser.</summary><published>2026-11-24T00:00:00Z</published>'
    .'<author><name>RDI Tester</name></author><arxiv:primary_category term="cs.AI"/></entry></feed>';
$items=rdi_parse_arxiv_atom($xml);
okArxiv(count($items)===1,'Atom parser reads an arXiv entry');
okArxiv($items[0]['arxivId']==='2611.12345','arXiv version suffix is normalized');
okArxiv($items[0]['category']==='Artificial Intelligence','arXiv category is mapped');
$src=file_get_contents(__DIR__ . '/../includes/research_news.php');
okArxiv(strpos($src,'https://rss.arxiv.org/atom/')!==false,'official Atom feed fallback is configured');
okArxiv(strpos($src,'CURL_HTTP_VERSION_1_1')!==false,'HTTP/1.1 compatibility mode is enabled');
okArxiv(strpos($src,'CURL_IPRESOLVE_V4')!==false,'IPv4 retry path is enabled');
$cfg=file_get_contents(__DIR__ . '/../config/research-news.php');
okArxiv(strpos($cfg,'RDI_ARXIV_CONTACT_EMAIL')!==false,'arXiv contact email is configurable');
echo "Phase 12 arXiv resilience tests passed.\n";
