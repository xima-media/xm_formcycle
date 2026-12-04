insert into `be_users` (`uid`, `pid`, `tstamp`, `username`, `password`, `admin`, `usergroup`, `options`, `lang`, `email`, `realName`, `disable`, `starttime`, `endtime`)
values (1, 0, 0, 'admin', '$argon2i$v=19$m=65536,t=4,p=1$QVoxNUpzOU5Ed3E3LjNJbg$n9uRlf7vPh7OoWba6R7yec8nW3cLZh9KfxwVJvodNFw', 1, '', 3, 'default', 'admin@example.com', 'Admin User', 0, 0, 0),
	(2, 0, 0, 'editor', '$argon2i$v=19$m=65536,t=4,p=1$QVoxNUpzOU5Ed3E3LjNJbg$n9uRlf7vPh7OoWba6R7yec8nW3cLZh9KfxwVJvodNFw', 0, '1', 3, 'default', 'editor@example.com', 'Editor User', 0, 0, 0);
