CREATE DATABASE UBILocations;

USE UBILocations;

CREATE TABLE admins (
    id          char(64)        NOT NULL,
    username    varchar(256)    NOT NULL,
    password    varchar(256)    NOT NULL,
    approved    tinyint         DEFAULT 0,

    CONSTRAINT PK_admins PRIMARY KEY (id)
);

CREATE TABLE locations (
    id              char(64)        NOT NULL,
    name            varchar(512)    NOT NULL,
    description     varchar(4096)   NOT NULL,

    CONSTRAINT PK_locations PRIMARY KEY (id)
);

CREATE TABLE connections (
    id_start        char(64)        NOT NULL,
    id_end          char(64)        NOT NULL,
    description     varchar(4096)   NOT NULL,
    distance        int             NOT NULL,

    CONSTRAINT PK_connections PRIMARY KEY (id_start, id_end),
    CONSTRAINT FK_connections_locations_s FOREIGN KEY (id_start) REFERENCES locations (id),
    CONSTRAINT FK_connections_locations_e FOREIGN KEY (id_end)   REFERENCES locations (id)
);

CREATE TABLE uploads_locations (
    id              char(64)        NOT NULL,
    id_location     char(64)        NOT NULL,
    upload_name     varchar(256)    NOT NULL,
    upload_time     datetime        NOT NULL,
    upload_type     varchar(64)     NOT NULL,

    CONSTRAINT PK_uploads PRIMARY KEY (id),
    CONSTRAINT FK_uploads_locations FOREIGN KEY (id_location) REFERENCES locations (id)
);

CREATE TABLE uploads_connections (
    id              char(64)        NOT NULL,
    id_start        char(64)        NOT NULL,
    id_end          char(64)        NOT NULL,
    upload_name     varchar(256)    NOT NULL,
    upload_time     datetime        NOT NULL,
    upload_type     varchar(64)     NOT NULL,

    CONSTRAINT PK_uploads PRIMARY KEY (id),
    CONSTRAINT FK_uploads_connections FOREIGN KEY (id_start, id_end) REFERENCES connections (id_start, id_end)
);
