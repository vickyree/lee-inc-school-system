<?php
declare(strict_types=1);
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#14213d">
  <meta name="description" content="Lee Inc. School System — school administration and timetable management.">
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="stylesheet" href="assets/style.css">
  <title>Lee Inc. School System</title>
</head>
<body>
  <header class="topbar"><div class="brand-mark">LEE</div><div><strong>LEE INC.</strong><span> SCHOOL SYSTEM</span></div><span class="pill">MVP FOUNDATION</span></header>
  <main>
    <section class="hero">
      <p class="eyebrow">SMARTER SCHOOL ADMINISTRATION</p>
      <h1>One school.<br><em>One organised system.</em></h1>
      <p class="intro">Manage classes, teachers, subjects, rooms and school timetables from one simple platform.</p>
      <div class="actions"><a class="primary" href="#modules">Explore the platform</a><a class="secondary" href="#next">Development plan</a></div>
    </section>
    <section id="modules" class="section"><p class="eyebrow">VERSION 1</p><h2>Timetable management</h2><div class="cards">
      <article><b>01</b><h3>School setup</h3><p>Register the school, academic year, working days and lesson periods.</p></article>
      <article><b>02</b><h3>School resources</h3><p>Organise classes, streams, teachers, subjects and rooms.</p></article>
      <article><b>03</b><h3>Smart timetable</h3><p>Generate schedules while checking teacher, class and room clashes.</p></article>
      <article><b>04</b><h3>Timetable views</h3><p>View class, teacher, room and whole-school timetables.</p></article>
    </div></section>
    <section id="next" class="next"><p class="eyebrow">OUR FIRST MILESTONE</p><h2>Build the school setup, then generate a clash-free timetable.</h2><p>This starter is the project foundation. The next development step is the secure setup screens and timetable engine.</p></section>
  </main>
  <footer>© <?= date('Y') ?> Lee Inc. School System</footer>
  <script>if ('serviceWorker' in navigator) { window.addEventListener('load', () => navigator.serviceWorker.register('service-worker.js').catch(() => {})); }</script>
</body>
</html>
