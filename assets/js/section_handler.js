/**
 * Section Handler - Manages section selection and auto-generation
 */
class SectionHandler {
    constructor(options = {}) {
        this.courseSelector = options.courseSelector || '#course_id';
        this.yearSelector = options.yearSelector || '#year_id';
        this.sectionSelector = options.sectionSelector || '#section_id';
        this.sectionPreviewSelector = options.sectionPreviewSelector || '#section_preview';
        this.sectionPreviewTextSelector = options.sectionPreviewTextSelector || '#section_preview_text';
        this.baseUrl = options.baseUrl || (typeof _base_url_ !== 'undefined' ? _base_url_ : '');
        
        this.courseSelect = document.querySelector(this.courseSelector);
        this.yearSelect = document.querySelector(this.yearSelector);
        this.sectionSelect = document.querySelector(this.sectionSelector);
        this.sectionPreview = document.querySelector(this.sectionPreviewSelector);
        this.sectionPreviewText = document.querySelector(this.sectionPreviewTextSelector);
        
        this.init();
    }
    
    init() {
        if(this.courseSelect) {
            this.courseSelect.addEventListener('change', () => this.onCourseOrYearChange());
        }
        if(this.yearSelect) {
            this.yearSelect.addEventListener('change', () => this.onCourseOrYearChange());
        }
        if(this.sectionSelect) {
            this.sectionSelect.addEventListener('change', () => this.updatePreview());
        }
        
        if(this.courseSelect && this.yearSelect && this.courseSelect.value && this.yearSelect.value) {
            this.loadSections();
        }
    }
    
    onCourseOrYearChange() {
        if(this.sectionSelect) {
            this.sectionSelect.innerHTML = '<option value="">Select Section</option>';
        }
        this.hidePreview();
        this.loadSections();
    }
    
    loadSections() {
        if(!this.courseSelect || !this.yearSelect) return;
        
        const courseId = this.courseSelect.value;
        const yearId = this.yearSelect.value;
        
        if(!courseId || !yearId) return;
        
        const url = `${this.baseUrl}classes/Ajax.php?f=get_sections_for_enrollment&course_id=${courseId}&year_id=${yearId}`;
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    this.updateSectionOptions(data.data);
                }
            })
            .catch(error => {
                console.error('Error loading sections:', error);
            });
    }
    
    updateSectionOptions(sections) {
        if(!this.sectionSelect) return;
        
        this.sectionSelect.innerHTML = '<option value="">Select Section</option>';
        
        sections.forEach(section => {
            const option = document.createElement('option');
            option.value = section.letter;
            option.textContent = section.name;
            option.dataset.fullName = section.name;
            this.sectionSelect.appendChild(option);
        });
        
        if(sections.length === 1) {
            this.sectionSelect.value = sections[0].letter;
            this.updatePreview();
        }
        
        const event = new Event('change');
        this.sectionSelect.dispatchEvent(event);
    }
    
    updatePreview() {
        if(!this.sectionPreview) return;
        
        const selectedOption = this.sectionSelect ? this.sectionSelect.options[this.sectionSelect.selectedIndex] : null;
        if(selectedOption && selectedOption.dataset.fullName) {
            if(this.sectionPreviewText) {
                this.sectionPreviewText.textContent = selectedOption.dataset.fullName;
            } else {
                this.sectionPreview.textContent = `Final Section: ${selectedOption.dataset.fullName}`;
            }
            this.showPreview();
        } else {
            this.hidePreview();
        }
    }
    
    showPreview() {
        if(this.sectionPreview) {
            this.sectionPreview.style.display = 'block';
        }
    }
    
    hidePreview() {
        if(this.sectionPreview) {
            this.sectionPreview.style.display = 'none';
        }
    }
    
    setSection(letter) {
        if(this.sectionSelect) {
            this.sectionSelect.value = letter;
            this.updatePreview();
        }
    }
    
    getSectionName() {
        if(!this.sectionSelect) return '';
        const selectedOption = this.sectionSelect.options[this.sectionSelect.selectedIndex];
        return selectedOption && selectedOption.dataset.fullName ? selectedOption.dataset.fullName : '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if(document.getElementById('section_handler')) {
        window.sectionHandler = new SectionHandler();
    }
});
