//Define module for the inventory tab to live in.
InventoryApp.module('InventoryTab', function (InventoryTab, App, Backbone, Marionette, $, _) {
  //Define a composite view to be used to show the modal box that allows the user to add a new
  //item to the inventory. A composite view is used because the vendor dropdown needs to be a item
  //view nested inside the modal box.
  InventoryTab.ItemAddModalView = Marionette.CollectionView.extend({

    //Define the tab for this view. div is default, we don't need to explicitly define it, but we are.
    tagName : "div",

    //When this view is instanciated, run this function
    initialize : function() {
      //use tpl to fetch the template, and pass it to handlebars
      this.template = Handlebars.compile(tpl.get('currentInventory/itemDetailsModal'));
    },

    //Define the ItemView to use with this composite view. It will be the vendor list view
    childView: InventoryTab.ItemDetailsModalVendorListView,

    //Define the container for the itemlist view. It will be the select.
    childViewContainer: "select",

    //Define the events to be associated with this view
    events : {
      'click .save' : 'saveItem',
      'click .cancel' : 'cancelAction'
    },

    //Function to be called when the save button is clicked
    saveItem : function() {
      //Get the values from the fields and put them in an object to pass to the model
      var fields = {
        name:$('#name').val(),
        quantity : $('#quantity').val(),
        description : $('#description').val(),
        email_threshold : $('#emailThreshold').val(),
        item_url : $('#itemUrl').val(),
        vendor_id: $('#vendor-list').val(),
        on_order_quantity: '0'
      };
      //Send the object of parameters to the model to be saved with the addItem function.
      //The result will be returned to the result variable
      var result = this.model.addItem(fields);
      //If the save was successful
      if (result) {
        //Remove the fade overlay and modalbox
        $('#fade').removeClass('fade');
        $('#modalBox').removeClass('modalBox');
        //close the modal box view
        App.tabDiv.getRegion('modalArea').empty();
      }
    },

    //Function to be called when the cancel button is clicked
    cancelAction : function() {
      //Remove the fade overlay and modal box
      $('#fade').removeClass('fade');
      $('#modalBox').removeClass('modalBox');
      //Clost the modal box
      App.tabDiv.getRegion('modalArea').empty();
    }
  });
});
