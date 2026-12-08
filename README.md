Openbook Resource Folder
=====================
[![Moodle Plugin CI](https://github.com/a-camacho/moodle-mod_openbook/actions/workflows/moodle-plugin-ci.yml/badge.svg?branch=main)](https://github.com/a-camacho/moodle-mod_openbook/actions/workflows/moodle-plugin-ci.yml)
[![MDL Shield](https://img.shields.io/endpoint?url=https%3A%2F%2Fmdlshield.com%2Fapi%2Fbadge%2Fmod_openbook)](https://mdlshield.com/plugins/mod_openbook)
[![Latest Release](https://img.shields.io/github/v/release/a-camacho/moodle-mod_openbook?sort=semver&color=orange)](https://github.com/a-camacho/moodle-mod_openbook/releases)
[![camp](https://camp-registry.org/badge/mod_openbook.svg)](https://camp-registry.org/plugin/mod_openbook.html)
[![PHP Support](https://img.shields.io/badge/php-8.1--8.4-blue)](https://github.com/a-camacho/moodle-mod_openbook/actions)
[![Moodle Support](https://img.shields.io/badge/Moodle-4.5--5.3+-orange)](https://github.com/a-camacho/moodle-mod_openbook/actions)
[![License GPL-3.0](https://img.shields.io/github/license/a-camacho/moodle-mod_openbook?color=lightgrey)](https://github.com/a-camacho/moodle-mod_openbook/blob/main/LICENSE)
[![GitHub contributors](https://img.shields.io/github/contributors/a-camacho/moodle-mod_openbook)](https://github.com/a-camacho/moodle-mod_openbook/graphs/contributors)

This file is part of the mod_openbook plugin for Moodle - <http://moodle.org/>

*Authors:*    André Camacho (<andre.camacho@unige.ch>), Luca Bösch (<luca.boesch@bfh.ch>)<br>
*Copyright:*  2025 University of Geneva, www.unige.ch<br>
*License:*    [GNU GPL v3 or later](https://www.gnu.org/copyleft/gpl.html)<br>

This plugin has started as a fork of the mod_publication plugin for Moodle

*Author:*    Hannes Laimer, Philipp Hager, Andreas Windbichler, Simeon Naydenov<br>
*Copyright:* [Academic Moodle Cooperation](https://www.academic-moodle-cooperation.org)<br>
*License:*   [GNU GPL v3 or later](https://www.gnu.org/copyleft/gpl.html)

Description
-----------

This plugin is primarily designed to allow students to upload files for later access, for instance during an exam.
Teachers have the ability to approve documents manually, or documents can be automatically approved.
Teachers can choose if files can be shared between students. They can also chose if student sharing approval is needed or automatic.
PDF documents can be set to be opened in PDF.js for better handling. For exam purposes, documents can be set to be opened in
Moodle's secure layout window.

Usage
-------

A possible teaching scenario could look like this: 

* A teacher opens the Openbook Resource Folder activity for submission. He chooses if submissions are approved automatically.
She also chooses if submissions are private (cannot be shared between students), can be shared between students (with student
approval) or are shared automatically.

* Students submit documents during the submission period ("Upload from" / "To" settings). Both dates are optional: without a
start date students can upload as soon as the activity is available, without an end date uploads stay open, and if no date is set
at all students can upload at any time. Students also choose whether they want to share the documents with peers or not (if
sharing and student approval are enabled).

* Once the submission period ends (or at any time, if no end date is set)
  * Teacher approves documents (if needed).
  * Students can access (download) uploaded documents.

* Accessing the documents can be restricted to them being opened in PDF.js.

* Equally, the display of the documents can be set to happen in Moodle 'secure layout', so that there is way to access the rest of
the system, making it a safe way to use during an exam.

Installation
------------

* Copy the module code directly to the mod/openbook directory.
* Log into Moodle as administrator.
* Open the administration area (http://your-moodle-site/admin) to start the installation automatically.

Server requirements
-------------------

The bundled PDF.js viewer is made of JavaScript module files with the `.mjs` extension. Browsers only load them if the web server
sends them with a JavaScript content type (`text/javascript` or `application/javascript`). Some servers do not know the `.mjs`
extension and send `text/plain` or `application/octet-stream` instead: the viewer then opens, but no PDF is displayed.

To check your server, look at the `Content-Type` header returned for one of these files:

    curl -I https://your-moodle-site/mod/openbook/pdfjs-dist/build/pdf.mjs

If it is not a JavaScript content type, add the mapping and reload the web server:

* Apache: add `AddType text/javascript .mjs` to the server or virtual host configuration (or add `mjs` to the JavaScript line of
`/etc/mime.types`).
* nginx: add `mjs` to the JavaScript line of `mime.types`, for instance `application/javascript js mjs;`.

This applies to both the modern and the legacy viewer.


Privacy API
--------------

The plugin fully implements the Moodle Privacy API.


Documentation
-------------

You can find documentation for the plugin on :
* [Github](https://github.com/a-camacho/moodle-mod_openbook/issues).
* [Moodle Plugin Repository]()

Bug Reports / Support
---------------------

We try our best to deliver bug-free plugins, but we can not test the plugin for every platform,
database, PHP and Moodle version. If you find any bug please report it on
[GitHub](https://moodle.org/plugins/openbook). Please
provide a detailed bug description, including the plugin and Moodle version and, if applicable, a
screenshot.

You may also post general questions on the plugin on GitHub, but note that we do not have the
resources to provide detailed support.


License
-------

This plugin is free software: you can redistribute it and/or modify it under the terms of the GNU
General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version.

The plugin is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without
even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
General Public License for more details.

You should have received a copy of the GNU General Public License with Moodle. If not, see
<http://www.gnu.org/licenses/>.
