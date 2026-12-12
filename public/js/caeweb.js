/*
 * Shared setup for every CAEWeb page, loaded after the libraries.
 *
 * The apps were written for Marionette 1.5. Marionette 3 and 4 removed
 * Application#module and Application#addRegions; the two small helpers
 * below put them back, so the apps keep their original structure.
 */

// Marionette 1.x was also reachable as Backbone.Marionette, which the apps use.
Backbone.Marionette = Backbone.Marionette || Marionette;

// Laravel rejects writes without the page's CSRF token.
$.ajaxSetup({
  headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

// App.module('Name', function (Name, App, Backbone, Marionette, $, _) {...})
// gives every file of an app a shared namespace object, App.Name.
Marionette.Application.prototype.module = function (name, definition) {
  var parent = this;
  var app = this;
  _.each(name.split('.'), function (part) {
    parent[part] = parent[part] || {};
    parent = parent[part];
  });
  if (definition) {
    definition.call(parent, parent, app, Backbone, Marionette, $, _);
  }
  return parent;
};

// App.addRegions({ tabArea: '#tabsDiv' }) makes App.tabArea a region.
Marionette.Application.prototype.addRegions = function (regions) {
  var app = this;
  _.each(regions, function (selector, name) {
    app[name] = new Marionette.Region({ el: selector });
  });
};
