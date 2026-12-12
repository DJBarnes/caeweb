EmployeeApp.module('MyHoursTab', function (MyHoursTab, App, Backbone, Marionette, $, _) {
  MyHoursTab.MyHoursView = Marionette.View.extend({

    initialize : function(options) {
      this.options = options || {};
      this.template = Handlebars.compile(tpl.get('myHours/myHours'));
    },

    regions: {
        clockInOutSection: '#clockInOutSection',
        shiftFilterSection: '#shiftFilterSection',
        shiftListSection: '#shiftListSection'
    },

    id:'myHoursContent',
    
  });
});