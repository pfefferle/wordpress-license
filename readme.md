# Creative Commons License for WordPress #

This plugins adds the Creative Commons license of choice to a website's metadata.


## Configuration ##

The plugin provides no UI for configuring it.  Instead, you must define a PHP
constant named `CC_LICENSE`.  This is most easily done by adding a snippet like
the following to your wp-config.php file:

    define('CC_LICENSE', 'https://creativecommons.org/licenses/by-nc-sa/4.0/');


## Questions ##

**What exactly does this plugin add to my site?**

It adds a `<link rel="license" />` element to each page of your site.  It also
adds an appropriate element to the XML feeds (rdf, rss, atom) for your site.

The `robots.txt` gets a `License` line, as described in the
[RSL 1.0 standard](https://rslstandard.org/rsl).  It points to an RSL document
that the plugin serves at `/?rsl=1.0`.  This does not work if your site has a
`robots.txt` file of its own.

If one of the following plugins is active, the license is added there too:

* [WebFinger](https://wordpress.org/plugins/webfinger/) and
  [host-meta](https://wordpress.org/plugins/host-meta/): a `license` link in
  the host-meta document and in the WebFinger response of a post.
* [NodeInfo](https://wordpress.org/plugins/nodeinfo/): a `license` entry in
  the `metadata` of the NodeInfo and NodeInfo2 documents.
* [ActivityPub](https://wordpress.org/plugins/activitypub/): a `license`
  property for posts and comments and a `preferredLicense` property for the
  profiles of the authors and the blog, as described in
  [FEP-6757](https://w3id.org/fep/6757).  The NodeInfo document of the
  ActivityPub plugin gets the `license` entry too.

**Which WordPress version do I need?**

The RSS 2.0 and RDF feeds need WordPress 7.2 or newer, because the plugin uses
the `wp_feed_namespaces` filter to add its XML namespaces.  With an older
version these two feeds are not valid XML.

**Can I override the license for a specific post?**

Yes, a filter named `cc_license` is called before returning the license.  You
can override that value under whatever circumstances you want.

**Why does WordPress not offer updates for this plugin?**

The plugin sets the `Update URI` header to
<https://github.com/pfefferle/wordpress-license/>, so WordPress does not
update it with the WordPress.org plugin of the same name.  Updates have to be
installed from GitHub.


## Development ##

The plugin comes with a [wp-env](https://www.npmjs.com/package/@wordpress/env)
setup.  It needs Node.js and Docker:

    npm install
    npm run env-start

`npm run env-stop` stops the site again.
