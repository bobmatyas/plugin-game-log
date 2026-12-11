(function () {
	'use strict';

	const { registerPlugin } = wp.plugins;
	const { PluginDocumentSettingPanel } = wp.editor;
	const { TextControl } = wp.components;
	const { useEntityProp } = wp.coreData;
	const { useSelect } = wp.data;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	/**
	 * Meta values are strings. Keep a blank rating blank instead of turning it into 0.
	 *
	 * @param {unknown} value Stored meta value.
	 * @return {string} Value safe for a text input.
	 */
	function metaText(value) {
		if (value === undefined || value === null || value === '') {
			return '';
		}

		return String(value);
	}

	/**
	 * Game Details sidebar for rating, release date, and IGDB ID.
	 */
	function GameDetailsPanel() {
		const postType = useSelect(function (select) {
			return select('core/editor').getCurrentPostType();
		}, []);
		const [meta, setMeta] = useEntityProp('postType', 'game', 'meta');
		const values = meta || {};

		if (postType !== 'game') {
			return null;
		}

		function updateMeta(key, value) {
			const next = Object.assign({}, values);
			next[key] = value;
			setMeta(next);
		}

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'game-log-details',
				title: __('Game Details', 'mode7-game-log'),
			},
			el(TextControl, {
				label: __('Rating', 'mode7-game-log'),
				type: 'number',
				min: 1,
				max: 10,
				step: 0.1,
				value: metaText(values._game_rating),
				help: __('Rate the game from 1 to 10.', 'mode7-game-log'),
				onChange: function (value) {
					updateMeta('_game_rating', value);
				},
			}),
			el(TextControl, {
				label: __('Release Date', 'mode7-game-log'),
				type: 'date',
				value: metaText(values._game_release_date),
				onChange: function (value) {
					updateMeta('_game_release_date', value);
				},
			}),
			el(TextControl, {
				label: __('IGDB ID', 'mode7-game-log'),
				value: metaText(values._game_igdb_id),
				readOnly: true,
				help: __('Internal IGDB identifier', 'mode7-game-log'),
			})
		);
	}

	registerPlugin('game-log-details', {
		render: GameDetailsPanel,
	});
})();
