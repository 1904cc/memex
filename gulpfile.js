const gulp = require('gulp');
const sass = require('gulp-sass')(require('sass'));
const autoprefixer = require('gulp-autoprefixer');

const source = 'assets/source/stylesheets/*.scss';

function stylesheets() {
  return gulp.src(source)
    .pipe(sass({ style: 'compressed' }).on('error', sass.logError))
    .pipe(autoprefixer({ overrideBrowserslist: ['defaults'] }))
    .pipe(gulp.dest('assets/build/stylesheets'));
}

function watch() {
  gulp.watch(source, stylesheets);
}

exports.stylesheets = stylesheets;
exports.build = stylesheets;
exports.default = gulp.series(stylesheets, watch);
