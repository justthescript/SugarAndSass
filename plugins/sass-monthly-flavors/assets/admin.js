jQuery(function ($) {
	var $rows = $('[data-sf-rows]'), tmpl = $('#tmpl-sf-row').html(), next = Date.now();
	$rows.sortable({ handle: '.sf-handle', axis: 'y' });

	function niceName(t) { return (t || '').replace(/[-_]+/g, ' ').replace(/\s+/g, ' ').trim(); }
	function addRow(a) {
		var i = next++, name = niceName(a.title);
		var html = tmpl.split('__i__').join(i).split('__id__').join(a.id).split('__url__').join($('<div>').text(a.url).html()).split('__name__').join($('<div>').text(name).html());
		$rows.append(html);
	}

	var galleryFrame;
	$('[data-sf-add-photos]').on('click', function () {
		if (!galleryFrame) {
			galleryFrame = wp.media({ title: 'Add flavor photos', button: { text: 'Add to gallery' }, library: { type: 'image' }, multiple: 'add' });
			galleryFrame.on('select', function () { galleryFrame.state().get('selection').each(function (m) { addRow(m.toJSON()); }); });
		}
		galleryFrame.open();
	});
	$rows.on('click', '[data-sf-remove]', function () { $(this).closest('.sf-row').remove(); });

	var flyerFrame, $id = $('[data-sf-flyer-id]'), $url = $('[data-sf-flyer-url]'), $prev = $('[data-sf-flyer-preview]');
	function preview(u) { $prev.html(u ? $('<img alt="">').attr('src', u) : '<p>No picture selected.</p>'); }
	$('[data-sf-choose-flyer]').on('click', function () {
		if (!flyerFrame) {
			flyerFrame = wp.media({ title: 'Choose this month’s flavor list picture', button: { text: 'Use this picture' }, library: { type: 'image' }, multiple: false });
			flyerFrame.on('select', function () { var a = flyerFrame.state().get('selection').first().toJSON(); $id.val(a.id); $url.val(a.url); preview(a.url); });
		}
		flyerFrame.open();
	});
	$('[data-sf-clear-flyer]').on('click', function () { $id.val(''); $url.val(''); preview(''); });
	$url.on('change', function () { $id.val(''); preview($url.val()); });
});
