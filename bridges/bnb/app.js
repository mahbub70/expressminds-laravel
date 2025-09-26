require('./bnb-config');
const express = require('express');
const app = express();

const {
    web3
} = require('./bridge/methods');
const {
    gateways
} = require('./bridge/gateways');

gateways(app);
init();

console.log('Trying to connect to the Node');

async function init() {

    try {

        web3.eth.getBlockNumber().then((block) => {
            console.log('Connected to BSC Network: Current block number is ' + block);

            app.listen(global.port, () => {
                console.log(`BSC Bridge has been started...`)

                global.database.query({
                    text: 'SELECT value FROM settings WHERE key = $1',
                    values: ['system-monitor.database'],
                }).then(data => {
                    console.log('DB Result for BNB query ' + JSON.stringify(data.rows[0]));
                });

            });
        });

    } catch (error) {
        console.log("Connection Error with the BSC node with the following error:");
        console.log(error);
        process.exit(1);
    }
}
