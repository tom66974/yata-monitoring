document.addEventListener('DOMContentLoaded', () => {

    const new_row = document.getElementById('yata-server-new');
    const open_btn = document.getElementById('yata-server-open-new');
    const close_btn = document.getElementById('yata-server-close-new');
    const add_btn = document.getElementById('yata-server-add-new');
    const url_input = document.getElementById('yata-server-url');
    const api_key_input = document.getElementById('yata-server-api-key');
    const table_body = document.getElementById('yata-servers-table-body');
    const message = document.getElementById('yata-server-message');


    // Basculer l'affichage du menu d'ajout
    function toggle_new_row(force_open = null)
    {

        const should_open = force_open === null
        ? !new_row.classList.contains('display')
        : force_open;

        new_row.classList.toggle('display', should_open);
        message.textContent = '';

        url_input.value = 'https://servertest.com';
        api_key_input.value = 'API_KEY_TEST';

        if (should_open)
        {
            url_input.focus();
        } else {
            url_input.value = '';
            api_key_input.value = '';
        }

    }


    // Retire le serveur a la table visuelement
    function remove_server_to_table(id_to_remove)
    {

        const row = table_body.querySelector(`tr[data-server-id="${id_to_remove}"]`);
        if (row)
        {
            row.remove();
        }

        const remaining_servers = table_body.querySelectorAll('tr[data-server-id]');
        if (remaining_servers.length === 0)
        {
            const empty_row = document.createElement('tr');
            empty_row.id = 'yata-server-empty-row';
            
            const cell = document.createElement('td');
            cell.colSpan = 4;
            cell.textContent = 'Aucun serveur enregistré';

            empty_row.appendChild(cell);
            table_body.insertBefore(empty_row, new_row);
        }

    }


    // Ajoute le serveur a la table visuelelement
    function add_server_to_table(server)
    {
        
        const empty_row = document.getElementById('yata-server-empty-row');
        if (empty_row)
        {
            empty_row.remove();
        }

        const row = document.createElement('tr');
        row.dataset.serverId = server.id;

        const id_cell = document.createElement('td');
        const url_cell = document.createElement('td');
        const api_key_cell = document.createElement('td');
        const actions_cell = document.createElement('td');

        const link = document.createElement('a');
        link.href = server.url;
        link.textContent = server.url;

        const delete_btn = document.createElement('button');
        delete_btn.className = "btn yata-server-delete";
        delete_btn.dataset.id = server.id;
        delete_btn.textContent = "Supprimer";

        id_cell.textContent = server.id;
        url_cell.appendChild(link);
        api_key_cell.textContent = server.api_key;
        actions_cell.appendChild(delete_btn);

        row.append(id_cell, url_cell, api_key_cell, actions_cell);
        table_body.insertBefore(row, new_row);

    }
    

    // Retire le serveur de la table reelement
    async function handle_remove(button)
    {

        const id = button.dataset.id;

        if (!window.confirm('Voulez vous vraiment ?'))
        {
            return;
        }
        
        const form_data = new FormData();
        form_data.append('action', Yata_Monitoring_Config_Remove_Server.action);
        form_data.append('nonce', Yata_Monitoring_Config_Remove_Server.nonce);
        form_data.append('id', id);

        button.disabled = true;
        button.textContent = 'Supprimage..';
        message.textContent = '';

        try {
            const response = await fetch(Yata_Monitoring_Config_Remove_Server.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: form_data,
            });

            const result = await response.json();
            if (!response.ok || !result.success)
            {
                throw new Error(result.data?.message || 'Une erreur est survenu');
            }

            remove_server_to_table(id);
            message.textContent = result.data.message;
        } catch (error) {
            message.textContent = error;
        } finally {
            button.disabled = false;
            button.textContent = "Supprimer";
        }

    }


    // Ajoute le serveur a la table reelement
    async function handle_add()
    {

        const url = url_input.value;
        const api_key = api_key_input.value;

        if (!url || !api_key)
        {
            message.textContent = 'Veuillez remplir les deux champs';
            return;
        }

        const form_data = new FormData();
        form_data.append('action', Yata_Monitoring_Config_Add_Server.action);
        form_data.append('nonce', Yata_Monitoring_Config_Add_Server.nonce);
        form_data.append('url', url);
        form_data.append('api_key', api_key);

        add_btn.disabled = true;
        add_btn.textContent = 'Ajout..';
        message.textContent = '';

        try {
            const response = await fetch(Yata_Monitoring_Config_Add_Server.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: form_data,
            });

            const result = await response.json();
            if (!response.ok || !response.success)
            {
                throw new Error(result.data?.message || 'Une erreur est survenu');
            }

            add_server_to_table(result.data.server);
            toggle_new_row(false);
            message.textContent = result.data.message;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            add_btn.disabled = false;
            add_btn.textContent = 'Ajouter';
        }

    }


    // Listen les event de chaques buttons
    open_btn.addEventListener('click', () => toggle_new_row(true));
    close_btn.addEventListener('click', () => toggle_new_row(false));
    add_btn.addEventListener('click', handle_add);

    table_body.addEventListener('click', (event) => {
        const delete_btn = event.target.closest('.yata-server-delete');
        if (delete_btn)
        {
            handle_remove(delete_btn);
        }
    })
    

});