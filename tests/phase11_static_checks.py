from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]

def must(path,*needles):
    text=(ROOT/path).read_text(encoding='utf-8')
    for n in needles:
        assert n in text, f'{n!r} missing from {path}'

must('database/migrations/011_phase11_researcher_profiles.php','researcher_profiles','researcher_publications','public_slug','is_public')
must('database/schema.sql','CREATE TABLE IF NOT EXISTS researcher_profiles','CREATE TABLE IF NOT EXISTS researcher_publications')
must('api/v1/researcher-profile.php','ResearcherProfileController','current_user')
must('app/Services/ResearcherProfileService.php','completeness','normalizeOrcid','publicProfile','savePublication','deletePublication')
must('app/Database/ResearcherProfileRepository.php','publicProfileBySlug','publications','saveProfile')
must('index.php','id="researcherProfileForm"','id="researcherPublicationForm"','data-view="researcher"','phase11-researcher-profiles.js')
must('js/script.js',"'researcher'","researcher:'RDI Researcher Profile'")
must('js/phase11-researcher-profiles.js','loadMyProfile','loadPublicFromHash','renderPublicResearcher','researcherCopyPublic')
must('css/style.css','Phase 11: Researcher Profiles','.researcher-profile-layout','.researcher-public-header')
print('Phase 11 static checks passed.')
