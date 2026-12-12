CREATE TABLE tx_slotwise_service (
	title varchar(255) DEFAULT '' NOT NULL,
	description text,
	variants int(11) unsigned DEFAULT '0' NOT NULL,
	buffer int(11) unsigned DEFAULT NULL,
	resources text
);

CREATE TABLE tx_slotwise_variant (
	service int(11) unsigned DEFAULT '0' NOT NULL,
	label varchar(255) DEFAULT '' NOT NULL,
	duration int(11) unsigned DEFAULT '60' NOT NULL,
	price varchar(64) DEFAULT '' NOT NULL,
	KEY service (service)
);

CREATE TABLE tx_slotwise_resource (
	title varchar(255) DEFAULT '' NOT NULL,
	email varchar(255) DEFAULT '' NOT NULL,
	hours int(11) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_slotwise_hours (
	resource int(11) unsigned DEFAULT '0' NOT NULL,
	weekday tinyint(1) unsigned DEFAULT '1' NOT NULL,
	start_time time DEFAULT NULL,
	end_time time DEFAULT NULL,
	KEY resource (resource)
);

CREATE TABLE tx_slotwise_closure (
	title varchar(255) DEFAULT '' NOT NULL,
	date_from date DEFAULT NULL,
	date_to date DEFAULT NULL,
	resource int(11) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_slotwise_mailtext (
	kind varchar(16) DEFAULT '' NOT NULL,
	subject varchar(255) DEFAULT '' NOT NULL,
	intro text,
	outro text
);

CREATE TABLE tx_slotwise_booking (
	start int(11) unsigned DEFAULT '0' NOT NULL,
	end int(11) unsigned DEFAULT '0' NOT NULL,
	buffer int(11) unsigned DEFAULT '0' NOT NULL,
	status tinyint(1) unsigned DEFAULT '0' NOT NULL,
	service int(11) unsigned DEFAULT '0' NOT NULL,
	variant int(11) unsigned DEFAULT '0' NOT NULL,
	resource int(11) unsigned DEFAULT '0' NOT NULL,
	service_title varchar(255) DEFAULT '' NOT NULL,
	name varchar(255) DEFAULT '' NOT NULL,
	email varchar(255) DEFAULT '' NOT NULL,
	phone varchar(64) DEFAULT '' NOT NULL,
	note text,
	page int(11) unsigned DEFAULT '0' NOT NULL,
	token varchar(64) DEFAULT '' NOT NULL,
	admin_token varchar(64) DEFAULT '' NOT NULL,
	source varchar(16) DEFAULT '' NOT NULL,
	KEY slot (resource, start),
	KEY token (token),
	KEY admin_token (admin_token)
);
