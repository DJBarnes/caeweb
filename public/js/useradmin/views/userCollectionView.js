UserAdminApp.module('UserListTab', function (UserListTab, App, Backbone, Marionette, $, _) {
  UserListTab.UserCompositeView = Marionette.CollectionView.extend({
    
    childView: UserAdminApp.UserListTab.UserItemView,

    initialize : function(options) {
      this.options = options || {};
      this.template = Handlebars.compile(tpl.get(this.options.contentName));
    },

    id:'usersTable',

    childViewContainer: "tbody",

    events: {
      'click #addNew' : 'addNew'
    },

    addNew: function() {
      // To change
      // InventoryTab.InventoryController.showInventoryItemAddModal(this.model);
      UserListTab.UserListTabController.showUserAddModal(this.model);
    }
    
  });
});