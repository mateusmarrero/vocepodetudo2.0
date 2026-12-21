#!/usr/bin/env node
'use strict';

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const coursesModule = require(path.join(ROOT, 'src', 'data', 'courses.js'));
const courses = Array.isArray(coursesModule) ? coursesModule : (coursesModule.COURSES || []);
const byId = Object.fromEntries(courses.map((c) => [c.id, c]));

const cacheCourses = JSON.parse(fs.readFileSync(path.join(ROOT, 'api', 'cache_courses.json'), 'utf8'));
const cacheById = Object.fromEntries(cacheCourses.map((c) => [c.id, c]));
const details = JSON.parse(fs.readFileSync(path.join(ROOT, 'api', 'cache_course_details.json'), 'utf8'));

let checkedWithModuleHours = 0;
const errors = [];

for (const [id, det] of Object.entries(details)) {
  const syllabus = det && Array.isArray(det.syllabus) ? det.syllabus : [];
  if (!syllabus.length) continue;

  const moduleHours = syllabus.map((mod) => {
    const text = `${mod.title || ''} ${mod.description || ''}`;
    const match = text.match(/(\d+(?:[.,]\d+)?)\s*h\b/i);
    return match ? parseFloat(match[1].replace(',', '.')) : null;
  });

  if (moduleHours.every((h) => h !== null)) {
    checkedWithModuleHours += 1;
    const sum = moduleHours.reduce((acc, h) => acc + h, 0);
    const announcedJs = byId[id] ? Number(byId[id].workloadHours) : null;
    const announcedCache = cacheById[id] ? Number(cacheById[id].workloadHours) : null;

    if (announcedJs !== null && Math.abs(sum - announcedJs) > 0.01) {
      errors.push(`${id}: courses.js workloadHours (${announcedJs}h) != soma dos módulos (${sum}h)`);
    }
    if (announcedCache !== null && Math.abs(sum - announcedCache) > 0.01) {
      errors.push(`${id}: cache_courses.json workloadHours (${announcedCache}h) != soma dos módulos (${sum}h)`);
    }

    const resumeText = det.resumeTips && det.resumeTips.formattedText ? det.resumeTips.formattedText : '';
    if (resumeText && /\(\d+(?:[.,]\d+)?h\)/i.test(resumeText) && !resumeText.includes(`(${sum}h)`)) {
      errors.push(`${id}: resumeTips.formattedText não reflete (${sum}h)`);
    }
  }
}

if (errors.length > 0) {
  console.error('❌ Falha na validação de cargas horárias:');
  errors.forEach((e) => console.error(' -', e));
  process.exit(1);
}

console.log(`✅ Validação de cargas horárias aprovada: ${checkedWithModuleHours} curso(s) com horas por módulo conferidos (100% consistentes).`);
