import './bootstrap';

import maplibregl from 'maplibre-gl';
window.maplibregl = maplibregl;
import MaplibreGeocoder from '@maplibre/maplibre-gl-geocoder';
window.MaplibreGeocoder = MaplibreGeocoder;

import Cropper from 'cropperjs';
window.Cropper = Cropper;

import { Calendar } from 'fullcalendar';
window.Calendar = Calendar;
import deLocale from '@fullcalendar/core/locales/de';
window.calendarLocales = [deLocale];
