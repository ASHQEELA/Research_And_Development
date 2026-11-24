<?php
require_once __DIR__ . '/../Database/SystemConfigRepository.php';
class SystemConfigService {
    private $repo;
    private $keys=array('contactEmail','contactEndpoint','rdiEmailFormat','rdiEmailDomain','passwordResetMinutes','newsCategories','newsSources','newsTopics','newsTitleSimilarityThreshold','newsMinimumRelevanceScore','newsDefaultPublishDelayMinutes','newsAutomationIntervalHours','newsMaxItems');
    public function __construct($repo=null){$this->repo=$repo?:new SystemConfigRepository();}
    public function get($actor){if(!hasPermission($actor,'manage_system_config'))throw new DomainException('Permission denied: manage_system_config');return $this->repo->get($this->keys);}
    public function update($actor,$input){if(!hasPermission($actor,'manage_system_config'))throw new DomainException('Permission denied: manage_system_config');$v=array();
        if(isset($input['contactEmail'])){$email=trim((string)$input['contactEmail']);if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Contact email is invalid.');$v['contactEmail']=$email;}
        foreach(array('contactEndpoint','rdiEmailFormat','rdiEmailDomain','newsCategories','newsSources','newsTopics') as $k)if(array_key_exists($k,$input))$v[$k]=trim((string)$input[$k]);
        if(isset($input['passwordResetMinutes']))$v['passwordResetMinutes']=(string)max(10,min(120,(int)$input['passwordResetMinutes']));
        if(isset($input['newsAutomationIntervalHours']))$v['newsAutomationIntervalHours']=(string)max(1,min(168,(int)$input['newsAutomationIntervalHours']));
        if(isset($input['newsMaxItems']))$v['newsMaxItems']=(string)max(1,min(20,(int)$input['newsMaxItems']));
        if(isset($input['newsTitleSimilarityThreshold']))$v['newsTitleSimilarityThreshold']=(string)max(70,min(100,(float)$input['newsTitleSimilarityThreshold']));
        if(isset($input['newsMinimumRelevanceScore']))$v['newsMinimumRelevanceScore']=(string)max(0,min(100,(float)$input['newsMinimumRelevanceScore']));
        if(isset($input['newsDefaultPublishDelayMinutes']))$v['newsDefaultPublishDelayMinutes']=(string)max(0,min(10080,(int)$input['newsDefaultPublishDelayMinutes']));
        if(isset($v['newsSources'])){ $allowed=array_values(array_intersect(array('arxiv','crossref'),array_map('strtolower',array_filter(array_map('trim',explode(',',$v['newsSources'])))))); if(!$allowed)throw new InvalidArgumentException('Choose at least one research-news source: arxiv or crossref.'); $v['newsSources']=implode(',',$allowed); }
        $this->repo->save($v);audit_log('system_configuration_changed','settings',null,'Keys: '.implode(',',array_keys($v)),$actor);return $this->repo->get($this->keys);
    }
}
