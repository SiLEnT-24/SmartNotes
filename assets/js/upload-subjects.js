(() => {
  const department = document.getElementById('uploadDepartment');
  const semester = document.getElementById('uploadSemester');
  const courseSubject = document.getElementById('courseSubject');
  const customWrap = document.getElementById('customCourseSubjectWrap');
  const customInput = document.getElementById('customCourseSubject');
  const guideElement = document.getElementById('rgpvSubjectGuide');
  const help = document.getElementById('subjectSuggestionHelp');
  if (!department || !semester || !courseSubject || !customWrap || !customInput || !guideElement || !help) return;

  let guide;
  try {
    guide = JSON.parse(guideElement.textContent || '{}');
  } catch (error) {
    console.error('Could not read the RGPV subject guide.', error);
    help.textContent = 'Subject list could not be loaded. Select Other to enter the exact course name.';
    return;
  }

  const initialSelection = courseSubject.dataset.selected || '';
  let initialRender = true;

  const updateCustomSubject = () => {
    const isOther = courseSubject.value === '__other__';
    customWrap.hidden = !isOther;
    customInput.required = isOther;
  };

  const updateSubjects = () => {
    const selectedValue = initialRender ? initialSelection : '';
    if (!initialRender) customInput.value = '';
    const semesterMatch = semester.selectedOptions[0]?.textContent.match(/\d+/);
    const semesterNumber = semesterMatch ? semesterMatch[0] : '';
    const choices = guide[department.value]?.[semesterNumber] || [];

    courseSubject.replaceChildren();

    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = department.value && semesterNumber
      ? 'Select course subject...'
      : 'Select department and semester first...';
    courseSubject.appendChild(placeholder);

    choices.forEach((subject) => {
      const option = document.createElement('option');
      option.value = subject;
      option.textContent = subject;
      courseSubject.appendChild(option);
    });

    const otherOption = document.createElement('option');
    otherOption.value = '__other__';
    otherOption.textContent = 'Other / enter manually';
    courseSubject.appendChild(otherOption);

    if (choices.includes(selectedValue)) {
      courseSubject.value = selectedValue;
    } else if (selectedValue === '__other__') {
      courseSubject.value = '__other__';
    } else if (selectedValue) {
      courseSubject.value = '__other__';
      customInput.value = selectedValue;
    }

    updateCustomSubject();
    help.textContent = choices.length
      ? 'Select the course subject for this department and semester, or choose Other if your scheme differs.'
      : 'No reference list is available for this selection. Choose Other to enter the exact course name.';
    initialRender = false;
  };

  department.addEventListener('change', updateSubjects);
  semester.addEventListener('change', updateSubjects);
  courseSubject.addEventListener('change', updateCustomSubject);
  updateSubjects();
})();
