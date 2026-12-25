// Run the production submit handler with recording UI and network adapters.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname,'../assets/users/js/search.js'),'utf8');
const start = source.indexOf("    $('#search_form').submit(function (e) {");
const handler = source.slice(start,source.indexOf('    var prefilled', start));
const nodes = new Map(), requests = [], notices = [];
function node(key) {
    if(!nodes.has(key)) nodes.set(key,{classes:new Set(key==='#search-spinner'||key==='.search-results-card'?['d-none']:[]),attributes:{},disabled:false,value:'',content:'',
        submit(fn){this.onSubmit=fn;return this;},val(){return this.value;},find(){return node('button');},
        attr(key,value){if(value===undefined)return key==='action'?'/fixture/search':this.attributes[key];this.attributes[key]=value;return this;},
        prop(key,value){if(value===undefined)return this[key];this[key]=value;return this;},
        addClass(key){this.classes.add(key);return this;},removeClass(key){this.classes.delete(key);return this;},
        html(value){if(value===undefined)return this.content;this.content=value;return this;},text(value){this.content=value;return this;},serialize(){return 'fixture=1';}});
    return nodes.get(key);
}
function $(key){return typeof key==='string'?node(key):key;}
$.ajax=options=>requests.push(options);
vm.runInNewContext(handler,{$,toastr:{error(message){notices.push(message);}},updateGlobalCsrfHash(){},
    buildTravellerCard(row){return '<article>'+row.hash+'</article>';},escapeHtml(value){return value;}});
node('#sender-search-empty').content='<h2>No travellers on this route yet</h2>';
node('#select_location').value='Nigeria';node('#select_destination').value='United Kingdom';
const submit=()=>node('#search_form').onSubmit.call(node('#search_form'),{preventDefault(){}});
submit();assert.equal(requests.length,1);assert(!node('#search-spinner').classes.has('d-none'));
assert.equal(node('#search-results').attributes['aria-busy'],'true');assert(node('button').disabled);
submit();assert.equal(requests.length,1,'Repeated submit while searching does not start another request');
requests[0].success({status:true,travellers:[{hash:'fixture-result'}]});requests[0].complete();
assert(node('#search-spinner').classes.has('d-none'));assert(!node('button').disabled);
assert(!node('.search-results-card').classes.has('d-none'));assert(node('#search-results').content.includes('fixture-result'));
submit();requests[1].success({status:false,msg:'No travellers'});requests[1].complete();
assert(node('#search-spinner').classes.has('d-none'));assert(node('#search-results').content.includes('No travellers on this route yet'));
submit();requests[2].error();requests[2].complete();
assert(node('#search-spinner').classes.has('d-none'));assert(!node('button').disabled);assert.match(notices.join(' '), /try again/);
assert.equal(node('#search-results').attributes['aria-busy'],'false');
console.log('PASS: search loading starts and stops across results, empty results, errors and duplicate submissions.');

// The flag is informational. Compare the real card and booking action both ways.
const cardContext = {base_url: '/fixture/'};
vm.runInNewContext(source.slice(source.indexOf('    function escapeHtml'), source.indexOf('    // Book opens')) +
    source.slice(source.indexOf('    function buildTravellerCard'), source.indexOf('    var flags =')), cardContext);
const trip = {hash: 'example', destination: 'Nigeria', available_space: 5, profile_completed: 1};
const standard = cardContext.buildTravellerCard(trip);
const marked = cardContext.buildTravellerCard({...trip, in_person_only: true});
const badge = '<span class="smb-dropoff-badge">Drop off in person only</span>';
assert(marked.includes(badge));
assert.equal(marked.replace(badge, ''), standard);
assert(marked.includes('data-traveller-book'));
