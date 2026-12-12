EmployeeApp.module('MyHoursTab', function (MyHoursTab, App, Backbone, Marionette, $, _) {
  MyHoursTab.ShiftListView = Marionette.CollectionView.extend({
    
    childView: EmployeeApp.MyHoursTab.ShiftItemView,

    initialize : function(options) {
        this.options = options || {};
        this.template = Handlebars.compile(tpl.get(this.options.contentName));
        this.collection.bind('add', MyHoursTab.MyHoursController._showClockInOut, this);
        // When a shift changes, recalculate the total hours, then redraw.
        this.collection.bind('change', function () {
            MyHoursTab.MyHoursController._getTotalHours(_.bind(this.render, this));
        }, this);
        this.model.bind('change', this.render, this);
    },

    id:'shiftListTable',

    childViewContainer: "tbody"
    
  });
});