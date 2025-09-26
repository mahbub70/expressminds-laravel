// Load libraries
require('../../tron-config');
let mysql = require('mysql');
const TronWeb = require('tronweb')
const bigInt = require("big-integer");

const { Client } = require('pg');
const ethers = require("ethers");
const axios = require("axios");

global.database = new Client(global.database_credentials)
global.database.connect();

let web3;
let baseUrl;

try {

    baseUrl = 'https://api.trongrid.io';

    const HttpProvider = TronWeb.providers.HttpProvider;
    const fullNode = new HttpProvider(baseUrl);
    const solidityNode = new HttpProvider(baseUrl);
    const eventServer = new HttpProvider(baseUrl);

    web3 = new TronWeb(fullNode,solidityNode,eventServer);
    web3.setHeader({"TRON-PRO-API-KEY": global.TRONGRID_API_KEY});

} catch (error) {
    console.log(error);
    process.exit(1);
}

exports.web3 = web3;
exports.baseUrl = baseUrl;

// This function used to transfer from user's wallet to the system wallet
const walletTransferToMainWallet = (wallet, callback, confirmation) => {
    return signMainWalletTrxTransaction(wallet, callback, confirmation);
}
exports.walletTransferToMainWallet = walletTransferToMainWallet;


const walletTransferTrcToMainWallet = (wallet, callback, confirmation) => {
    return sendFeeAndWithdrawToMain(wallet, callback, confirmation);
}

exports.walletTransferTrcToMainWallet = walletTransferTrcToMainWallet;


// Get account balance
const getAccountBalance = async (address, contract, callback) => {
    if (contract != '') {

        createTokenContract(contract, async (instance) => {

            web3.setAddress(address);

            let res = await instance.balanceOf(address).call();

            instance.decimals().call((error, decimals) => {
                callback(res.toString(), decimals);
            });

        });
    } else {
        web3.trx.getBalance(address).then((balance) => {
            callback(balance, 6);
        });
    }
}
exports.getAccountBalance = getAccountBalance;

const createTokenContract = (address, callback) => {
    web3.contract().at(address).then(callback);
};

exports.createTokenContract = createTokenContract;

const toFixed = (x) => {
    if (Math.abs(x) < 1.0) {
        var e = parseInt(x.toString().split('e-')[1]);
        if (e) {
            x *= Math.pow(10, e - 1);
            x = '0.' + (new Array(e)).join('0') + x.toString().substring(2);
        }
    } else {
        var e = parseInt(x.toString().split('+')[1]);
        if (e > 20) {
            e -= 20;
            x /= Math.pow(10, e);
            x += (new Array(e + 1)).join('0');
        }
    }
    return x;
}

exports.toFixed = toFixed;

const weiToNumber = (amount, decimals) => {

    let bnAmount = web3.toBigNumber(amount)
    let decimal = web3.toBigNumber('10').pow(web3.toBigNumber(decimals));

    return toFixed(bnAmount / decimal);
}

exports.weiToNumber = weiToNumber;

// Start transferring to main wallet
const walletWithdrawFromMainWallet = (wallet, callback, confirmation) => {
    if (wallet.contract) {
        return signMainWalletTrcTransaction(wallet, callback, confirmation);
    } else {
        return signMainWalletTrxTransaction(wallet, callback, confirmation);
    }
}

exports.walletWithdrawFromMainWallet = walletWithdrawFromMainWallet;

// Set signed transaction
const signMainWalletTrxTransaction = (wallet, callback, confirmation) => {

        try {

            web3.trx.getBandwidth(wallet.address).then((bandwidth) => {

                let amount = wallet.amount;

                if(parseFloat(bandwidth) < 350 && wallet.amount_deducted) {
                    amount = wallet.amount_deducted;
                }

                web3.trx.sendTransaction(wallet.to, numberToWei(amount, 6), wallet.private_key).then((data) => {
                    confirmation(data);
                }).catch((error) => {
                    console.log(error);
                    callback(error);
                });

            });

        } catch (error) {
            console.log(error);
            throw error;
        }
};

exports.signMainWalletTrxTransaction = signMainWalletTrxTransaction;

// Set signed transaction
const signMainWalletTrcTransaction = async (wallet, callback) => {

    try {

        createTokenContract(wallet.contract, async (instance) => {

            web3.setAddress(wallet.address);

            instance.decimals().call(async (error, decimals) => {

                let amount = wallet.amount;
                let parameter = [{type: 'address', value: wallet.to}, {type: 'uint256', value: numberToWei(amount, decimals).toString()}];
                let options = {
                    feeLimit: 100000000
                }

                const transactionObject = await web3.transactionBuilder.triggerSmartContract(
                    web3.address.toHex(wallet.contract),
                    "transfer(address,uint256)",
                    options,
                    parameter,
                    web3.address.toHex(wallet.address),
                );

                let signedTransaction = await web3.trx.sign(transactionObject.transaction, wallet.private_key);

                let broadcastTransaction = await web3.trx.sendRawTransaction(signedTransaction);

                callback(broadcastTransaction);
            });

        });

    } catch (error) {
        console.log(error);
        throw error;
    }
};

exports.signMainWalletTrcTransaction = signMainWalletTrcTransaction;


const sendFeeAndWithdrawToMain = (deposit, callback, confirmation) => {

    createTokenContract(deposit.contract, async (instance) => {

        estimateEnergy(deposit.contract, deposit.address, deposit.wallet, parseFloat(deposit.amount)).then((response) => {

            console.log(response.data);

            let energy = response.data.energy_used;
            let amountInTrx = (1000 * parseFloat(energy) * 0.000001).toFixed(3);

            //if(deposit.nonce <= 1) {
            //    amountInTrx = 1;
            //}

            console.log('Fee amount in TRX: ' + amountInTrx);

            web3.trx.getBandwidth(deposit.address).then((bandwidth) => {

                //web3.trx.getBalance(address).then((balance) => {

                    //if(parseFloat(bandwidth) >= 400) {
                    //    sendTrcToMainWallet(instance, deposit, callback, confirmation)
                    //} else {

                        web3.trx.sendTransaction(deposit.address, numberToWei(amountInTrx, 6), deposit.private_key).then((data) => {
                            if (data.txid) {
                                console.log('Tx Hash For TRC movement is ' + data.txid);
                                sendTrcToMainWallet(instance, deposit, callback, confirmation)
                            }
                        }).catch((error) => {
                            console.log(error);
                            callback(error);
                        });
                    //}

                //});
            });
        });
    });
};

exports.sendFeeAndWithdrawToMain = sendFeeAndWithdrawToMain;

const sendTrcToMainWallet = (instance, deposit, callback, confirmation) => {

    web3.setAddress(deposit.address);

    instance.decimals().call(async (error, decimals) => {

        let parameter = [{type: 'address', value: deposit.wallet}, {
            type: 'uint256',
            value: numberToWei(deposit.amount, decimals).toString()
        }];

        let options = {
            feeLimit: 100000000
        }

        const transactionObject = await web3.transactionBuilder.triggerSmartContract(
            web3.address.toHex(deposit.contract),
            "transfer(address,uint256)",
            options,
            parameter,
            web3.address.toHex(deposit.address),
        );

        let signedTransaction = await web3.trx.sign(transactionObject.transaction, deposit.address_private_key);

        let broadcastTransaction = await web3.trx.sendRawTransaction(signedTransaction);

        confirmation(broadcastTransaction);

    });
};

exports.sendTrcToMainWallet = sendTrcToMainWallet;

const numberToWei = (amount, decimals) => {

    console.log("Decimals: " + (parseInt(decimals)+1));

    let formatted = Number(amount).toFixed(parseInt(decimals)+1).match(new RegExp('^-?\\d+(?:\.\\d{0,' + (decimals || -1) + '})?'))[0];

    let result = toFixed(formatted * Math.pow(10, decimals));

    if(decimals < 18) {
        console.log("Returned:" + result);
        return parseInt(result);
    }

    console.log("Returned 2:" + result);

    return result;
}

exports.numberToWei = numberToWei;

async function encodeParams(inputs) {

    const AbiCoder = ethers.utils.AbiCoder;
    const ADDRESS_PREFIX_REGEX = /^(41)/;

    let typesValues = inputs
    let parameters = ''
    if (typesValues.length == 0)
        return parameters
    const abiCoder = new AbiCoder();
    let types = [];
    const values = [];
    for (let i = 0; i < typesValues.length; i++) {
        let { type, value } = typesValues[i];
        if (type == 'address')
            value = value.replace(ADDRESS_PREFIX_REGEX, '0x');
        else if (type == 'address[]')
            value = value.map(v => toHex(v).replace(ADDRESS_PREFIX_REGEX, '0x'));
        types.push(type);
        values.push(value);
    }
    try {
        parameters = abiCoder.encode(types, values).replace(/^(0x)/, '');
    } catch (ex) {
        console.log(ex);
    }
    return parameters
}

async function estimateEnergy(contractAddress, senderAddress, receiverAddress, amount) {
    let senderAddress_hex = web3.address.toHex(senderAddress);
    let inputs = [
        { type: 'address', value: senderAddress_hex },
        { type: 'uint256', value: amount }
    ]
    let data = await encodeParams(inputs);

    return await axios.post(baseUrl + '/wallet/triggerconstantcontract', {
        "owner_address": senderAddress,
        "contract_address": contractAddress,
        "function_selector": "transfer(address,uint256)",
        "parameter": data,
        "visible": true,
    });
}
