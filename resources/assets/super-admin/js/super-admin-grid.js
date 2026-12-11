/*-------------------------------------------------*/
/* grid  */
/*-------------------------------------------------*/

    admin.grid = {

        selected : [], // array with selected items

        init : function(){

            let trs = document.querySelectorAll(".select-table tr");
            trs.forEach(tr => {
                tr.addEventListener('click', function(event) {

                    if (event.target.tagName == "TD"){
                        input = event.target.closest("tr").getElementsByClassName("row-selector")[0];
                        if (input){
                            id = input.dataset.id;
                            document.querySelectorAll(".row-"+id+" .row-selector").forEach( input =>{
                                input.checked ^= 1;
                            } );
                            admin.grid.check_status();
                        }
                    }
                }, false);
            });

          // allow dropdown to extend outside responsive table
            let table = document.querySelector('.table-responsive');
            if (table){
                table.addEventListener('show.bs.dropdown', function (event) {
                    document.querySelector('.table-responsive').style.overflow = "inherit";
                });
                table.addEventListener('hide.bs.dropdown', function (event) {
                    document.querySelector('.table-responsive').style.overflow = "auto";
                });
            }

            admin.grid.init_scroll_shadows();
            admin.grid.check_status();
        },

        // mark horizontal scrollers so frozen columns get an edge shadow
        // only while other columns are scrolled underneath them
        init_scroll_shadows : function(){

            document.querySelectorAll(".grid-table-scroll").forEach(scroller => {
                if (!scroller.dataset.scrollShadows){
                    scroller.dataset.scrollShadows = 1;
                    scroller.addEventListener("scroll", function(){
                        admin.grid.update_scroll_shadows(scroller);
                    }, {passive:true});
                }
                admin.grid.update_scroll_shadows(scroller);
            });

            if (!admin.grid.scroll_shadows_resize){
                admin.grid.scroll_shadows_resize = true;
                window.addEventListener("resize", function(){
                    document.querySelectorAll(".grid-table-scroll").forEach(admin.grid.update_scroll_shadows);
                });
            }
        },

        update_scroll_shadows : function(scroller){

            let max_scroll = scroller.scrollWidth - scroller.clientWidth;
            scroller.classList.toggle("sa-scroll-left", scroller.scrollLeft > 1);
            scroller.classList.toggle("sa-scroll-right", scroller.scrollLeft < max_scroll - 1);
        },

        select_all : function(event,checkbox){

            document.querySelectorAll(".grid-row-checkbox").forEach(box => {
                box.checked = checkbox.checked;
            });
            admin.grid.check_status();
        },

        select_row : function (event,checkbox){
            admin.grid.check_status();
        },

        check_status : function(){

            admin.grid.selected = [];

            let all_select = true;
            let num_selected = 0;

            document.querySelectorAll(".grid-row-checkbox").forEach( box => {

                if (!box.checked){
                    all_select = false;
                    box.closest("tr").classList.remove("selected");
                }else{
                    box.closest("tr").classList.add("selected");
                    if (!admin.grid.selected.includes(box.dataset.id)){
                        admin.grid.selected.push(box.dataset.id);
                        num_selected ++;
                    }
                }
            })

            let select_all = document.getElementById("grid-select-all");
            if (select_all){
                select_all.checked = all_select && num_selected > 0;
                select_all.indeterminate = num_selected > 0 && !all_select;
            }

            let elms = document.querySelectorAll(".show-on-rows-selected");
            elms.forEach(el=>{
                if(num_selected){
                    el.classList.remove("d-none");
                }else{
                    el.classList.add("d-none");
                }
                let el_selected = el.querySelectorAll(".selected");
                if (el_selected.length){
                    let str = el_selected[0].getAttribute("data");
                    el.querySelectorAll(".selected")[0].innerHTML = str.replace('{n}',num_selected);
                }
            });

        },

        export_selected_row : function(event){

            let rows = admin.grid.selected.join();
            if (rows == ""){
                Swal.fire({
                    icon: 'info',
                    text: event.target.dataset.no_rows_selected,
                });
            }else{
                let href = event.target.getAttribute("href");
                window.location = href.replace('__rows__', rows);
            }

            event.preventDefault();
        },

        columns : {

            all : function(){
                document.querySelectorAll('.column-selector').forEach(cb => {
                    cb.checked = true;
                });
                admin.grid.columns.submit();
            },

            submit : function(){

                let selected = [];
                let defaults = new String(document.getElementById("grid-column-selector").dataset.defaults).split(",");
                document.querySelectorAll('.column-selector:checked').forEach(cb => {
                    selected.push(cb.value);
                });
                if (selected.length == 0) {
                    return;
                }

                let url = new URL(location);
                if (selected.sort().toString() == defaults.sort().toString()) {
                    url.searchParams.delete('_columns_');
                } else {
                    url.searchParams.set('_columns_', selected.join());
                }
                admin.ajax.navigate(url.toString());

            }
        },

        hotkeys : function() {

            document.removeEventListener("keydown", admin.grid.hotkeys_handle,false);
            document.addEventListener("keydown", admin.grid.hotkeys_handle,false);
        },

        hotkeys_handle : function (e){

            var tag = e.target.tagName.toLowerCase();

            if (tag == 'input' || tag == 'textarea' || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey) {
                return;
            }

            var current_page = document.querySelector('.pagination .page-item.active');

            switch(e.which) {

                case 82: // `r` for reload
                    admin.ajax.reload();
                    admin.toastr.success(__('refresh_succeeded'), {positionClass:"toast-top-center"});
                    break;

                case 83: // `s` for search
                    let qs = document.querySelector('input.grid-quick-search');
                    if (qs == null){
                        console.log('Quick search not enabled');
                    }else{
                        qs.focus();
                    }
                    break;

                case 70: // `f` for open filter
                    var myCollapse = document.getElementById('filter-box')
                    var bsCollapse = new bootstrap.Collapse(myCollapse, {
                        toggle: false
                    })
                    bsCollapse.toggle();
                    break;

                case 67: // `c` go to create page
                    document.querySelector('.grid-create-btn').click();
                    break;

                case 37: // `left` for go to prev page
                    if (current_page.previousElementSibling.querySelector("a") != null){
                        current_page.previousElementSibling.querySelector("a").click();
                    }
                    break;

                case 39: // `right` for go to next page
                    if (current_page.nextElementSibling.querySelector("a") != null){
                        current_page.nextElementSibling.querySelector("a").click();
                    }
                    break;

                case 46: // `delete` batch delete
                    if (admin.grid.selected.length){
                        document.querySelector(".batch-action.BatchDelete").click();
                    }
                    break;

                case 69: // `e` batch edit
                    if (admin.grid.selected.length){
                        document.querySelector(".batch-action.BatchEdit").click();
                    }
                    break;

                default: return;
            }
            e.preventDefault();

        }
    }
